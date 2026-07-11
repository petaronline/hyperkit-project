<?php
/**
 * HK_Post_Grid_Renderer
 *
 * Server-side companion to the Post Grid widget. Builds the WP_Query,
 * renders cards, renders pagination. Used both during the widget's
 * normal render() and from the AJAX handler when the user changes
 * filters or pages.
 *
 * @package HyperKit\Modules\PostGrid
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HK_Post_Grid_Renderer {

	/** @var array */
	private $settings;

	public function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/* =====================================================================
	 * QUERY
	 * ===================================================================== */

	/**
	 * Build the WP_Query from settings + state.
	 *
	 * @param array $state {
	 *     @type int    $page     Current page (1-indexed).
	 *     @type int    $term_id  Currently selected filter term.
	 *     @type string $taxonomy Taxonomy of the term.
	 * }
	 */
	public function build_query( array $state ) {
		$state = wp_parse_args( $state, array(
			'page'     => 1,
			'term_id'  => 0,
			'taxonomy' => '',
			'term_set' => '',
		) );

		$source = isset( $this->settings['source'] ) ? $this->settings['source'] : 'custom';

		// Current Page Query: respect the existing main query's archive
		// filters (category, tag, taxonomy archive, search, date archive,
		// author archive) but DO NOT inherit post-specific vars like
		// `p`, `name`, or `pagename` — those would lock WP_Query to a
		// single post and override our tax_query, defeating the entire
		// purpose of the widget.
		$args = array();
		if ( 'current' === $source && ! is_admin() && ! wp_doing_ajax() ) {
			global $wp_query;
			if ( $wp_query instanceof WP_Query && ! empty( $wp_query->query_vars ) ) {
				$inherit = array(
					// Taxonomy archive filters
					'cat', 'category_name', 'category__in', 'category__not_in', 'category__and',
					'tag', 'tag_id', 'tag__in', 'tag__not_in', 'tag__and', 'tag_slug__in', 'tag_slug__and',
					'tax_query', 'taxonomy', 'term',
					// Author archive
					'author', 'author_name', 'author__in', 'author__not_in',
					// Date archive
					'year', 'monthnum', 'day', 'w', 'm', 'hour', 'minute', 'second',
					// Search
					's',
					// Meta queries (CPT archives sometimes set these)
					'meta_query', 'meta_key', 'meta_value', 'meta_value_num', 'meta_compare',
				);
				foreach ( $inherit as $key ) {
					if ( isset( $wp_query->query_vars[ $key ] ) && '' !== $wp_query->query_vars[ $key ] ) {
						$args[ $key ] = $wp_query->query_vars[ $key ];
					}
				}
			}
		}

		// Post types — validated against public types. Always set from
		// settings, never inherited (Current Page Query mode shouldn't
		// silently change post type to whatever the surrounding page is).
		$post_types = $this->get_valid_post_types();
		$args['post_type'] = $post_types;

		$args['post_status']   = 'publish';
		$args['ignore_sticky_posts'] = true;

		// Per-page count (clamped).
		$per_page = isset( $this->settings['per_page'] ) ? (int) $this->settings['per_page'] : 9;
		$per_page = max( 1, min( 100, $per_page ) );
		$args['posts_per_page'] = $per_page;
		$args['paged']          = max( 1, (int) $state['page'] );

		// Order.
		$orderby = isset( $this->settings['orderby'] ) ? $this->settings['orderby'] : 'date';
		$allowed_orderby = array( 'date', 'modified', 'title', 'menu_order', 'rand', 'comment_count' );
		$args['orderby'] = in_array( $orderby, $allowed_orderby, true ) ? $orderby : 'date';

		$order = isset( $this->settings['order'] ) ? strtoupper( $this->settings['order'] ) : 'DESC';
		$args['order'] = ( 'ASC' === $order ) ? 'ASC' : 'DESC';

		// Taxonomy/term filtering — three layers, combined into one tax_query.
		//
		//   1. include_terms: ADDITIVE. When source=current and we're on a
		//      taxonomy archive, these terms are OR'd with the archive term
		//      (so /imaging/ + include="bifurcation" shows posts in EITHER).
		//      When source=custom, they restrict the query to those terms.
		//
		//   2. exclude_terms: NOT IN — always restrictive, removes posts in
		//      these terms from the result set.
		//
		//   3. Active filter tab: ANDed on top — narrows the result further.
		//
		// We build $tax_query manually instead of relying on WP's implicit
		// `cat=`/`category_name=`/etc. so the OR logic in step 1 actually
		// works (those query vars otherwise AND with our tax_query).
		$tax_query  = array();
		$static_tax = isset( $this->settings['taxonomy'] ) ? sanitize_key( $this->settings['taxonomy'] ) : '';

		if ( $static_tax && taxonomy_exists( $static_tax ) ) {
			$include_ids = $this->parse_term_list( isset( $this->settings['include_terms'] ) ? $this->settings['include_terms'] : '', $static_tax );
			$exclude_ids = $this->parse_term_list( isset( $this->settings['exclude_terms'] ) ? $this->settings['exclude_terms'] : '', $static_tax );

			// Build the OR set of terms whose posts should appear.
			$or_terms = $include_ids;

			if ( 'current' === $source ) {
				$current = $this->get_current_archive_term( $static_tax );
				if ( $current ) {
					// Add the archive term so source=current keeps showing
					// the archive's own posts.
					$or_terms[] = (int) $current->term_id;

					// Drop the implicit query-var filters so they don't AND
					// with our tax_query and break the OR semantics.
					unset(
						$args['cat'], $args['category_name'], $args['category__in'],
						$args['tag'], $args['tag_id'], $args['tag__in'], $args['tag_slug__in'],
						$args[ $static_tax ],
						$args['taxonomy'], $args['term']
					);
				}
			}

			$or_terms = array_values( array_unique( array_filter( array_map( 'intval', $or_terms ) ) ) );

			if ( ! empty( $or_terms ) ) {
				$tax_query[] = array(
					'taxonomy' => $static_tax,
					'field'    => 'term_id',
					'terms'    => $or_terms,
					'operator' => 'IN',
				);
			}

			if ( ! empty( $exclude_ids ) ) {
				$tax_query[] = array(
					'taxonomy' => $static_tax,
					'field'    => 'term_id',
					'terms'    => $exclude_ids,
					'operator' => 'NOT IN',
				);
			}
		}

		// Active filter tab — ANDs on top of whatever the static rules built.
		if ( $state['term_id'] && $state['taxonomy'] && taxonomy_exists( $state['taxonomy'] ) ) {
			$term = get_term( $state['term_id'], $state['taxonomy'] );
			if ( $term && ! is_wp_error( $term ) ) {
				$tax_query[] = array(
					'taxonomy' => $state['taxonomy'],
					'field'    => 'term_id',
					'terms'    => array( (int) $term->term_id ),
				);
			}
		} elseif ( $state['term_id'] && $static_tax ) {
			$term = get_term( $state['term_id'], $static_tax );
			if ( $term && ! is_wp_error( $term ) ) {
				$tax_query[] = array(
					'taxonomy' => $static_tax,
					'field'    => 'term_id',
					'terms'    => array( (int) $term->term_id ),
				);
			}
		} elseif ( isset( $state['term_id'] ) && (string) $state['term_id'] === '-1' ) {
			// Manual multi-term tab — comma-separated IDs come in via state.
			$set = isset( $state['term_set'] ) ? (string) $state['term_set'] : '';
			$ids = array_filter( array_map( 'intval', explode( ',', $set ) ) );
			if ( ! empty( $ids ) && $static_tax ) {
				$tax_query[] = array(
					'taxonomy' => $static_tax,
					'field'    => 'term_id',
					'terms'    => $ids,
					'operator' => 'IN',
				);
			}
		}

		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}
		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query;
		}

		return new WP_Query( $args );
	}

	/**
	 * Parse a comma-separated string of term IDs OR slugs into an array of
	 * term IDs. Slugs are resolved to IDs via get_term_by().
	 */
	private function parse_term_list( $raw, $taxonomy ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw || ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$parts  = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		$ids    = array();
		foreach ( $parts as $part ) {
			if ( ctype_digit( $part ) ) {
				$ids[] = (int) $part;
			} else {
				$term = get_term_by( 'slug', $part, $taxonomy );
				if ( $term ) {
					$ids[] = (int) $term->term_id;
				}
			}
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	private function get_valid_post_types() {
		$requested = isset( $this->settings['post_types'] ) ? (array) $this->settings['post_types'] : array( 'post' );
		$public    = get_post_types( array( 'public' => true ) );
		$valid     = array_intersect( $requested, array_keys( $public ) );
		return ! empty( $valid ) ? array_values( $valid ) : array( 'post' );
	}

	/* =====================================================================
	 * RENDER — single card
	 * ===================================================================== */

	/**
	 * Render one card. Expects WP loop state to already point at the post.
	 */
	public function render_card() {
		$post_id = get_the_ID();
		$layout  = isset( $this->settings['layout'] ) ? $this->settings['layout'] : 'under';
		$layout  = in_array( $layout, array( 'under', 'overlay' ), true ) ? $layout : 'under';

		$show = array(
			'image'     => $this->setting_yes( 'show_image', true ),
			'title'     => $this->setting_yes( 'show_title', true ),
			'excerpt'   => $this->setting_yes( 'show_excerpt', false ),
			'date'      => $this->setting_yes( 'show_date', false ),
			'cats'      => $this->setting_yes( 'show_categories', false ),
			'tags'      => $this->setting_yes( 'show_tags', false ),
			'author'    => $this->setting_yes( 'show_author', false ),
			'button'    => $this->setting_yes( 'show_button', false ),
		);

		$image_size  = isset( $this->settings['image_size'] ) ? $this->settings['image_size'] : 'medium_large';
		$button_text = isset( $this->settings['button_text'] ) ? $this->settings['button_text'] : __( 'Read More', 'hyperkit' );
		$excerpt_len = isset( $this->settings['excerpt_length'] ) ? max( 0, (int) $this->settings['excerpt_length'] ) : 100;
		$title_tag   = isset( $this->settings['title_tag'] ) ? $this->settings['title_tag'] : 'h3';
		$title_tag   = in_array( $title_tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $title_tag : 'h3';
		$link_full   = $this->setting_yes( 'link_full_card', false );

		$permalink = get_permalink( $post_id );

		$card_classes = array( 'hk-pg-card', 'hk-pg-card--' . $layout );
		if ( $link_full ) {
			$card_classes[] = 'hk-pg-card--linked';
		}

		// If linking the whole card, the wrapper is an <a>. Otherwise a div.
		$wrapper_open  = $link_full
			? '<a class="' . esc_attr( implode( ' ', $card_classes ) ) . '" href="' . esc_url( $permalink ) . '">'
			: '<div class="' . esc_attr( implode( ' ', $card_classes ) ) . '">';
		$wrapper_close = $link_full ? '</a>' : '</div>';

		echo $wrapper_open;

		// Image.
		if ( $show['image'] ) {
			$thumb_id = get_post_thumbnail_id( $post_id );
			$has_img  = $thumb_id || ! empty( $this->settings['fallback_image']['url'] );
			if ( $has_img ) {
				echo '<div class="hk-pg-card-image">';
				if ( $thumb_id ) {
					echo wp_get_attachment_image( $thumb_id, $image_size, false, array(
						'class'   => 'hk-pg-card-img',
						'loading' => 'lazy',
					) );
				} elseif ( ! empty( $this->settings['fallback_image']['url'] ) ) {
					printf(
						'<img class="hk-pg-card-img" src="%s" alt="%s" loading="lazy" />',
						esc_url( $this->settings['fallback_image']['url'] ),
						esc_attr( get_the_title() )
					);
				}
				echo '</div>';
			}
		}

		// Body.
		echo '<div class="hk-pg-card-body">';

		// Meta line: date + categories badge row.
		if ( $show['date'] || $show['cats'] || $show['author'] ) {
			echo '<div class="hk-pg-card-meta">';
			if ( $show['date'] ) {
				echo '<span class="hk-pg-meta-date">' . esc_html( get_the_date() ) . '</span>';
			}
			if ( $show['author'] ) {
				echo '<span class="hk-pg-meta-author">' . esc_html( get_the_author() ) . '</span>';
			}
			if ( $show['cats'] ) {
				$cats = get_the_category();
				if ( $cats ) {
					echo '<span class="hk-pg-meta-cats">';
					foreach ( $cats as $i => $cat ) {
						if ( $i > 0 ) {
							echo '<span class="hk-pg-meta-sep">,&nbsp;</span>';
						}
						printf( '<a href="%s">%s</a>', esc_url( get_category_link( $cat ) ), esc_html( $cat->name ) );
					}
					echo '</span>';
				}
			}
			echo '</div>';
		}

		// Title.
		if ( $show['title'] ) {
			$title_html = esc_html( get_the_title() );
			if ( ! $link_full ) {
				$title_html = sprintf( '<a href="%s">%s</a>', esc_url( $permalink ), $title_html );
			}
			printf( '<%1$s class="hk-pg-card-title">%2$s</%1$s>', esc_attr( $title_tag ), $title_html );
		}

		// Tags.
		if ( $show['tags'] ) {
			$tags = get_the_tags();
			if ( $tags ) {
				echo '<div class="hk-pg-card-tags">';
				foreach ( $tags as $tag ) {
					printf( '<a class="hk-pg-tag" href="%s">%s</a>', esc_url( get_tag_link( $tag ) ), esc_html( $tag->name ) );
				}
				echo '</div>';
			}
		}

		// Excerpt.
		if ( $show['excerpt'] ) {
			$raw = has_excerpt( $post_id ) ? get_the_excerpt() : wp_strip_all_tags( get_the_content() );
			$raw = wp_strip_all_tags( $raw );
			if ( $excerpt_len && mb_strlen( $raw ) > $excerpt_len ) {
				$raw = mb_substr( $raw, 0, $excerpt_len ) . '…';
			}
			if ( '' !== $raw ) {
				echo '<div class="hk-pg-card-excerpt">' . esc_html( $raw ) . '</div>';
			}
		}

		// Button.
		if ( $show['button'] && '' !== trim( $button_text ) ) {
			// If the whole card is already linked, the button is decorative
			// (no href), to avoid nested <a>. Otherwise it's a real link.
			if ( $link_full ) {
				printf( '<span class="hk-pg-card-button">%s</span>', esc_html( $button_text ) );
			} else {
				printf( '<a class="hk-pg-card-button" href="%s">%s</a>', esc_url( $permalink ), esc_html( $button_text ) );
			}
		}

		echo '</div>'; // .hk-pg-card-body
		echo $wrapper_close;
	}

	/* =====================================================================
	 * RENDER — pagination
	 * ===================================================================== */

	public function render_pagination( WP_Query $query, $current_page ) {
		$type = isset( $this->settings['pagination'] ) ? $this->settings['pagination'] : 'none';
		if ( ! in_array( $type, array( 'load_more', 'infinite', 'numbered' ), true ) ) {
			return '';
		}
		if ( $query->max_num_pages <= 1 ) {
			return '';
		}

		ob_start();

		if ( 'load_more' === $type ) {
			$label    = isset( $this->settings['load_more_text'] ) ? $this->settings['load_more_text'] : __( 'Load more', 'hyperkit' );
			$has_more = $current_page < $query->max_num_pages;
			printf(
				'<div class="hk-pg-pagination hk-pg-pagination--load-more"%s><button type="button" class="hk-pg-loadmore">%s</button></div>',
				$has_more ? '' : ' hidden',
				esc_html( $label )
			);
		} elseif ( 'infinite' === $type ) {
			echo '<div class="hk-pg-pagination hk-pg-pagination--infinite"><div class="hk-pg-sentinel" aria-hidden="true"></div></div>';
		} elseif ( 'numbered' === $type ) {
			echo '<nav class="hk-pg-pagination hk-pg-pagination--numbered" aria-label="' . esc_attr__( 'Posts pagination', 'hyperkit' ) . '">';
			$this->render_number_links( (int) $query->max_num_pages, (int) $current_page );
			echo '</nav>';
		}

		return ob_get_clean();
	}

	private function render_number_links( $max_pages, $current ) {
		$prev_label = '‹';
		$next_label = '›';

		// Always show prev/next, disabled at edges.
		printf(
			'<button type="button" class="hk-pg-page hk-pg-page--prev" data-page="%d"%s aria-label="%s">%s</button>',
			max( 1, $current - 1 ),
			$current <= 1 ? ' disabled' : '',
			esc_attr__( 'Previous page', 'hyperkit' ),
			esc_html( $prev_label )
		);

		// Window of page numbers around current. Strategy: 1 … current-1 current current+1 … max
		$window = 1;
		$pages  = array();
		for ( $i = 1; $i <= $max_pages; $i++ ) {
			if (
				$i === 1 || $i === $max_pages
				|| ( $i >= $current - $window && $i <= $current + $window )
			) {
				$pages[] = $i;
			}
		}
		$prev = 0;
		foreach ( $pages as $i ) {
			if ( $prev && $i - $prev > 1 ) {
				echo '<span class="hk-pg-page-ellipsis">…</span>';
			}
			$active = ( $i === $current );
			printf(
				'<button type="button" class="hk-pg-page%s" data-page="%d"%s>%d</button>',
				$active ? ' is-active' : '',
				$i,
				$active ? ' aria-current="page"' : '',
				$i
			);
			$prev = $i;
		}

		printf(
			'<button type="button" class="hk-pg-page hk-pg-page--next" data-page="%d"%s aria-label="%s">%s</button>',
			min( $max_pages, $current + 1 ),
			$current >= $max_pages ? ' disabled' : '',
			esc_attr__( 'Next page', 'hyperkit' ),
			esc_html( $next_label )
		);
	}

	/* =====================================================================
	 * RENDER — filter tabs
	 * ===================================================================== */

	public function render_tabs() {
		if ( ! $this->setting_yes( 'enable_tabs', false ) ) {
			return;
		}

		$tabs = $this->build_tabs();
		if ( empty( $tabs ) ) {
			return;
		}

		$show_count = $this->setting_yes( 'tabs_show_count', false );
		$default    = isset( $this->settings['tabs_default_index'] ) ? max( 0, (int) $this->settings['tabs_default_index'] ) : 0;

		echo '<div class="hk-pg-tabs" role="tablist">';
		foreach ( $tabs as $index => $tab ) {
			$active = ( $index === $default );
			printf(
				'<button type="button" class="hk-pg-tab%s" role="tab" aria-selected="%s" data-term="%s" data-taxonomy="%s"%s>',
				$active ? ' is-active' : '',
				$active ? 'true' : 'false',
				esc_attr( $tab['term_value'] ),
				esc_attr( $tab['taxonomy'] ),
				isset( $tab['term_set'] ) ? ' data-term-set="' . esc_attr( $tab['term_set'] ) . '"' : ''
			);
			echo '<span class="hk-pg-tab-label">' . esc_html( $tab['label'] ) . '</span>';
			if ( $show_count && isset( $tab['count'] ) ) {
				echo ' <span class="hk-pg-tab-count">(' . esc_html( $tab['count'] ) . ')</span>';
			}
			echo '</button>';
		}
		echo '</div>';
	}

	/**
	 * Resolve the configured tab source (auto/categories/tags/manual) into
	 * a normalized list of { label, term_value, taxonomy, term_set?, count? }.
	 *
	 * @return array
	 */
	public function build_tabs() {
		$source = isset( $this->settings['tabs_source'] ) ? $this->settings['tabs_source'] : 'auto';

		// Manual mode is independent of taxonomy resolution.
		if ( 'manual' === $source ) {
			return $this->build_tabs_manual();
		}

		// Resolve the effective taxonomy for the tab list.
		$tax = $this->resolve_tabs_taxonomy( $source );
		if ( empty( $tax ) || ! taxonomy_exists( $tax ) ) {
			return array();
		}

		$terms = $this->fetch_tab_terms( $tax );

		$tabs = array();

		// "All" tab.
		if ( $this->setting_yes( 'tabs_show_all', true ) ) {
			$tabs[] = array(
				'label'      => isset( $this->settings['tabs_all_label'] ) ? $this->settings['tabs_all_label'] : __( 'All', 'hyperkit' ),
				'term_value' => '',
				'taxonomy'   => $tax,
			);
		}

		foreach ( $terms as $term ) {
			$tabs[] = array(
				'label'      => $term->name,
				'term_value' => (string) $term->term_id,
				'taxonomy'   => $tax,
				'count'      => (int) $term->count,
			);
		}

		return $tabs;
	}

	/**
	 * Build tabs from the manual repeater rows.
	 */
	private function build_tabs_manual() {
		$tax    = isset( $this->settings['taxonomy'] ) ? sanitize_key( $this->settings['taxonomy'] ) : '';
		$tabs   = array();
		$manual = isset( $this->settings['tabs_manual'] ) && is_array( $this->settings['tabs_manual'] ) ? $this->settings['tabs_manual'] : array();

		// "All" tab.
		if ( $this->setting_yes( 'tabs_show_all', true ) ) {
			$tabs[] = array(
				'label'      => isset( $this->settings['tabs_all_label'] ) ? $this->settings['tabs_all_label'] : __( 'All', 'hyperkit' ),
				'term_value' => '',
				'taxonomy'   => $tax,
			);
		}

		foreach ( $manual as $row ) {
			if ( empty( $row['label'] ) || empty( $row['term_ids'] ) ) {
				continue;
			}
			$ids = $this->parse_term_list( $row['term_ids'], $tax );
			if ( empty( $ids ) ) {
				continue;
			}
			$tabs[] = array(
				'label'      => $row['label'],
				'term_value' => count( $ids ) === 1 ? (string) $ids[0] : '-1',
				'taxonomy'   => $tax,
				'term_set'   => implode( ',', $ids ),
			);
		}
		return $tabs;
	}

	/**
	 * Map the configured tab source to a concrete taxonomy.
	 */
	private function resolve_tabs_taxonomy( $source ) {
		switch ( $source ) {
			case 'categories':
				return 'category';
			case 'tags':
				return 'post_tag';
			case 'auto':
			default:
				return isset( $this->settings['taxonomy'] ) ? sanitize_key( $this->settings['taxonomy'] ) : '';
		}
	}

	/**
	 * Fetch the terms that should become tabs, applying show-mode (all /
	 * children of current archive / specific) and the various exclusion
	 * rules.
	 *
	 * Order of precedence (last wins):
	 *   1. Show mode determines the base set
	 *   2. Exclude lists remove terms
	 *   3. Force-exclude removes terms unconditionally
	 *   4. Force-include adds terms back in (bypasses show mode AND excludes)
	 */
	private function fetch_tab_terms( $taxonomy ) {
		$show_mode = isset( $this->settings['tabs_show'] ) ? $this->settings['tabs_show'] : 'all';

		$args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => $this->setting_yes( 'tabs_hide_empty', true ),
			'number'     => isset( $this->settings['tabs_max_terms'] ) ? max( 1, (int) $this->settings['tabs_max_terms'] ) : 100,
		);

		// Show mode.
		if ( 'children' === $show_mode ) {
			$current = $this->get_current_archive_term( $taxonomy );
			if ( $current ) {
				$args['parent'] = (int) $current->term_id;
			}
			// If we're not on a relevant archive, fall back to all terms
			// (don't set parent at all). This keeps the widget useful when
			// the same template is used both on archive and non-archive pages.
		} elseif ( 'specific' === $show_mode ) {
			$include = $this->parse_term_list( isset( $this->settings['tabs_include'] ) ? $this->settings['tabs_include'] : '', $taxonomy );
			if ( ! empty( $include ) ) {
				$args['include'] = $include;
			}
		}

		// Exclusions — combine all sources into a single deduplicated list.
		$exclude = $this->parse_term_list( isset( $this->settings['tabs_exclude'] ) ? $this->settings['tabs_exclude'] : '', $taxonomy );

		if ( $this->setting_yes( 'tabs_exclude_current', true ) ) {
			$current = $this->get_current_archive_term( $taxonomy );
			if ( $current ) {
				$exclude[] = (int) $current->term_id;
			}
		}

		// Force-exclude (CSV of IDs/slugs) — these IDs will be filtered by
		// taxonomy at the get_terms() level since exclude is taxonomy-scoped.
		$force_exclude = $this->parse_term_list( isset( $this->settings['tabs_force_exclude'] ) ? $this->settings['tabs_force_exclude'] : '', $taxonomy );
		$exclude       = array_merge( $exclude, $force_exclude );

		$exclude = array_values( array_unique( array_filter( array_map( 'intval', $exclude ) ) ) );
		if ( ! empty( $exclude ) ) {
			$args['exclude'] = $exclude;
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			$terms = array();
		}

		// Force-include (CSV of IDs/slugs) — fetched separately so they
		// bypass the show-mode constraint AND the exclude list. Resolved
		// against the active taxonomy.
		$force_include = $this->parse_term_list( isset( $this->settings['tabs_force_include'] ) ? $this->settings['tabs_force_include'] : '', $taxonomy );
		if ( ! empty( $force_include ) ) {
			$forced = get_terms( array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false, // bypass hide-empty too — user explicitly wants these
				'include'    => $force_include,
			) );
			if ( ! is_wp_error( $forced ) && is_array( $forced ) ) {
				// Merge while deduping by term_id (forced wins on duplicates).
				$by_id = array();
				foreach ( $terms as $term ) {
					$by_id[ $term->term_id ] = $term;
				}
				foreach ( $forced as $term ) {
					$by_id[ $term->term_id ] = $term;
				}
				$terms = array_values( $by_id );
			}
		}

		return $terms;
	}

	/**
	 * Get the WP_Term being archived on the current request, IF it matches
	 * the given taxonomy. Returns null off-archive.
	 */
	private function get_current_archive_term( $taxonomy ) {
		if ( ! function_exists( 'is_category' ) ) {
			return null;
		}
		// Cover category, tag, and any custom-taxonomy archive.
		if ( ! is_category() && ! is_tag() && ! is_tax() ) {
			return null;
		}
		$queried = get_queried_object();
		if ( ! $queried instanceof WP_Term ) {
			return null;
		}
		if ( $queried->taxonomy !== $taxonomy ) {
			return null;
		}
		return $queried;
	}

	/**
	 * Term post counts under the current static query (i.e. the count
	 * shown on each tab, refreshed after an AJAX filter change).
	 *
	 * @return array map of term_id (or '' for All) -> count
	 */
	public function get_tab_counts() {
		$counts = array();
		$tabs   = $this->build_tabs();
		foreach ( $tabs as $tab ) {
			$counts[ $tab['term_value'] ] = isset( $tab['count'] ) ? $tab['count'] : null;
		}
		return $counts;
	}

	/* =====================================================================
	 * Helpers
	 * ===================================================================== */

	private function setting_yes( $key, $default = false ) {
		if ( ! isset( $this->settings[ $key ] ) ) {
			return $default;
		}
		return ( 'yes' === $this->settings[ $key ] ) || ( true === $this->settings[ $key ] );
	}
}
