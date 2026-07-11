/**
 * HyperKit Lineup — icon picker (Tabler/Lucide style).
 *
 * Reads icons from window.HK_LINEUP_ICONS (localized by PHP via the
 * HK_Icons library). Each entry has shape:
 *   { slug, name, kw, svg }   // svg is a ready-to-drop inline string
 *
 * On pick:
 *   - the input field receives the slug (e.g. "palette")
 *   - the preview <span> next to the input is filled with the SVG
 *
 * Public surface: any element with `data-hk-icon-picker` and a
 * `data-target` attribute (matching the input id) opens the modal.
 */
(function () {
	'use strict';

	var icons   = window.HK_LINEUP_ICONS || [];
	var modal   = null;
	var grid    = null;
	var search  = null;
	var current = null;  // current target input id

	function ensureModal() {
		if ( modal ) return;

		modal = document.createElement( 'div' );
		modal.className = 'hk-icon-modal';
		modal.innerHTML =
			'<div class="hk-icon-modal__backdrop" data-close></div>' +
			'<div class="hk-icon-modal__panel" role="dialog" aria-modal="true" aria-label="Pick an icon">' +
				'<div class="hk-icon-modal__head">' +
					'<input type="search" class="hk-icon-modal__search" placeholder="Search icons…" />' +
					'<button type="button" class="hk-icon-modal__close" data-close aria-label="Close">×</button>' +
				'</div>' +
				'<div class="hk-icon-modal__grid"></div>' +
				'<div class="hk-icon-modal__foot">' +
					'<span class="hk-icon-modal__count"></span>' +
				'</div>' +
			'</div>';

		document.body.appendChild( modal );

		grid   = modal.querySelector( '.hk-icon-modal__grid' );
		search = modal.querySelector( '.hk-icon-modal__search' );

		modal.addEventListener( 'click', function ( e ) {
			if ( e.target.matches( '[data-close]' ) ) {
				close();
			}
		} );

		search.addEventListener( 'input', function () {
			render( search.value.trim().toLowerCase() );
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && modal.classList.contains( 'is-open' ) ) {
				close();
			}
		} );
	}

	function render( query ) {
		var filtered = icons;
		if ( query ) {
			filtered = icons.filter( function ( ic ) {
				if ( ic.slug.indexOf( query ) !== -1 ) return true;
				if ( ic.name && ic.name.toLowerCase().indexOf( query ) !== -1 ) return true;
				if ( ic.kw   && ic.kw.toLowerCase().indexOf( query )   !== -1 ) return true;
				return false;
			} );
		}

		var html = filtered.map( function ( ic ) {
			return (
				'<button type="button" class="hk-icon-modal__cell" ' +
				'data-slug="' + ic.slug + '" title="' + escapeAttr( ic.name ) + '">' +
					ic.svg +
					'<span class="hk-icon-modal__cell-label">' + escapeHtml( ic.name ) + '</span>' +
				'</button>'
			);
		} ).join( '' );

		grid.innerHTML = html || '<p class="hk-icon-modal__empty">No icons match that search.</p>';
		modal.querySelector( '.hk-icon-modal__count' ).textContent =
			filtered.length + ' / ' + icons.length;

		// Bind cell clicks.
		grid.querySelectorAll( '.hk-icon-modal__cell' ).forEach( function ( cell ) {
			cell.addEventListener( 'click', function () {
				pick( cell.getAttribute( 'data-slug' ) );
			} );
		} );
	}

	function open( targetId ) {
		ensureModal();
		current = targetId;
		modal.classList.add( 'is-open' );
		render( '' );
		// Focus search after the modal paints.
		setTimeout( function () { search.focus(); }, 30 );
	}

	function close() {
		if ( ! modal ) return;
		modal.classList.remove( 'is-open' );
		current = null;
	}

	function pick( slug ) {
		if ( ! current ) return;
		var input = document.getElementById( current );
		if ( ! input ) { close(); return; }
		input.value = slug;
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		updatePreview( current, slug );
		close();
	}

	function updatePreview( inputId, slug ) {
		var preview = document.querySelector(
			'.hk-icon-preview[data-preview-for="' + inputId + '"]'
		);
		if ( ! preview ) return;
		var match = icons.find( function ( i ) { return i.slug === slug; } );
		preview.innerHTML = match ? match.svg : '';
	}

	function escapeHtml( str ) {
		return String( str || '' )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}
	function escapeAttr( str ) {
		return escapeHtml( str ).replace( /"/g, '&quot;' );
	}

	// Wire up "Browse icons" buttons.
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '[data-hk-icon-picker]' );
		if ( ! btn ) return;
		e.preventDefault();
		open( btn.getAttribute( 'data-target' ) );
	} );

	// Live-update preview when the user types a slug manually.
	document.addEventListener( 'input', function ( e ) {
		if ( ! e.target.matches || ! e.target.matches( '[data-hk-icon-input]' ) ) return;
		updatePreview( e.target.id, e.target.value.trim() );
	} );
})();
