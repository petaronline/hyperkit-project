/**
 * HyperKit — Post Grid frontend behavior.
 *
 * Wires up filter tab clicks, load-more, infinite scroll, and numbered
 * pagination. All updates go through one AJAX endpoint that returns
 * rebuilt card HTML + pagination HTML + per-tab counts.
 */
(function ($) {
    'use strict';

    var ENDPOINT = (window.HK_PostGrid && window.HK_PostGrid.ajaxUrl) || '/wp-admin/admin-ajax.php';
    var ACTION   = (window.HK_PostGrid && window.HK_PostGrid.action) || 'hk_post_grid_query';
    var NONCE    = (window.HK_PostGrid && window.HK_PostGrid.nonce) || '';

    function HKPostGrid(el) {
        this.el = el;
        this.$el = $(el);

        try {
            this.config = JSON.parse(el.getAttribute('data-config') || '{}');
        } catch (e) {
            this.config = {};
        }

        this.state = {
            page: 1,
            term: this.findActiveTerm(),
            taxonomy: this.config.taxonomy || '',
            termSet: '',
            loading: false,
            hasMore: this.$el.find('.hk-pg-pagination--load-more').is(':not([hidden])'),
        };

        this.bind();

        if ((this.config.pagination || '') === 'infinite') {
            this.setupInfiniteScroll();
        }
    }

    HKPostGrid.prototype.findActiveTerm = function () {
        var $active = this.$el.find('.hk-pg-tab.is-active');
        if (!$active.length) return '';
        return $active.attr('data-term') || '';
    };

    HKPostGrid.prototype.bind = function () {
        var self = this;

        // Tabs
        this.$el.on('click', '.hk-pg-tab', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var term = $btn.attr('data-term') || '';
            var taxonomy = $btn.attr('data-taxonomy') || self.config.taxonomy;
            var termSet = $btn.attr('data-term-set') || '';

            if (self.state.loading) return;
            if (term === self.state.term && termSet === self.state.termSet) return;

            self.state.term = term;
            self.state.taxonomy = taxonomy;
            self.state.termSet = termSet;
            self.state.page = 1;

            self.$el.find('.hk-pg-tab').removeClass('is-active').attr('aria-selected', 'false');
            $btn.addClass('is-active').attr('aria-selected', 'true');

            self.fetch({ replace: true });
        });

        // Load more
        this.$el.on('click', '.hk-pg-loadmore', function (e) {
            e.preventDefault();
            if (self.state.loading || !self.state.hasMore) return;
            self.state.page += 1;
            self.fetch({ append: true });
        });

        // Numbered pagination
        this.$el.on('click', '.hk-pg-page', function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.is('[disabled]') || $btn.hasClass('is-active')) return;
            var page = parseInt($btn.attr('data-page'), 10);
            if (!page || self.state.loading) return;

            self.state.page = page;
            self.fetch({
                replace: true,
                onDone: function () {
                    if (self.config.scrollOnPage) {
                        var rect = self.el.getBoundingClientRect();
                        var top = rect.top + window.pageYOffset - 40;
                        window.scrollTo({ top: top, behavior: 'smooth' });
                    }
                }
            });
        });
    };

    HKPostGrid.prototype.setupInfiniteScroll = function () {
        var self = this;
        var sentinel = this.el.querySelector('.hk-pg-sentinel');
        if (!sentinel || typeof IntersectionObserver === 'undefined') return;

        this.observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && self.state.hasMore && !self.state.loading) {
                    self.state.page += 1;
                    self.fetch({ append: true });
                }
            });
        }, { rootMargin: '200px' });

        this.observer.observe(sentinel);
    };

    HKPostGrid.prototype.fetch = function (opts) {
        opts = opts || {};
        var self = this;

        this.state.loading = true;
        this.$el.addClass('is-loading');

        var data = {
            action: ACTION,
            nonce: NONCE,
            settings: this.config.settings || '{}',
            page: this.state.page,
            term: this.state.term,
            taxonomy: this.state.taxonomy,
            term_set: this.state.termSet,
        };

        $.post(ENDPOINT, data)
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    self.handleError();
                    return;
                }

                var $grid = self.$el.find('.hk-pg-grid');

                if (opts.replace) {
                    $grid.html(res.data.html || '');
                } else if (opts.append) {
                    $grid.append(res.data.html || '');
                }

                self.state.hasMore = !!res.data.has_more;
                self.updatePagination(res.data);
                self.updateEmpty(res.data);

                if (typeof opts.onDone === 'function') {
                    opts.onDone();
                }
            })
            .fail(function () { self.handleError(); })
            .always(function () {
                self.state.loading = false;
                self.$el.removeClass('is-loading');
            });
    };

    HKPostGrid.prototype.updatePagination = function (data) {
        // Replace the pagination block with the server-rendered version
        // (handles numbered page changes, load-more visibility, etc.).
        var html = data.pagination || '';
        var $existing = this.$el.find('.hk-pg-pagination');
        if (html) {
            if ($existing.length) {
                $existing.replaceWith(html);
            } else {
                this.$el.append(html);
            }
        } else if ($existing.length) {
            $existing.remove();
        }

        // Re-attach observer for infinite scroll if present.
        if ((this.config.pagination || '') === 'infinite' && this.observer) {
            this.observer.disconnect();
            this.setupInfiniteScroll();
        }

        // Hide load-more button when nothing more to fetch.
        var $loadMoreWrap = this.$el.find('.hk-pg-pagination--load-more');
        if ($loadMoreWrap.length) {
            if (this.state.hasMore) {
                $loadMoreWrap.removeAttr('hidden');
            } else {
                $loadMoreWrap.attr('hidden', 'hidden');
            }
        }
    };

    HKPostGrid.prototype.updateEmpty = function (data) {
        var $empty = this.$el.find('.hk-pg-empty');
        if (!$empty.length) return;

        if ((data.found || 0) === 0 && this.state.page === 1) {
            $empty.removeAttr('hidden');
        } else {
            $empty.attr('hidden', 'hidden');
        }
    };

    HKPostGrid.prototype.handleError = function () {
        // Roll back the page increment so a retry doesn't skip a page.
        if (this.state.page > 1) {
            this.state.page -= 1;
        }
    };

    function init(scope) {
        var root = scope || document;
        root.querySelectorAll('.hk-post-grid').forEach(function (el) {
            if (el._hkPostGrid) return;
            el._hkPostGrid = new HKPostGrid(el);
        });
    }

    // Elementor frontend init (handles editor preview re-renders)
    $(window).on('elementor/frontend/init', function () {
        if (!window.elementorFrontend) return;
        elementorFrontend.hooks.addAction('frontend/element_ready/hk_post_grid.default', function ($scope) {
            init($scope[0]);
        });
    });

    // Plain frontend init
    $(function () { init(); });
})(jQuery);
