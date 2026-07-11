/**
 * HyperKit Lineup — Elementor editor enhancements.
 *
 * The events repeater's `title_field` only has access to the picker's
 * own values (event_id), not the linked event's title. This script
 * runs in the Elementor editor and rewrites each collapsed repeater
 * row's label to show the event's category/title instead of just
 * "Event #ID".
 *
 * Mechanism: when the widget loads or its panel re-renders, scan the
 * repeater rows, read the selected <option> text from the underlying
 * SELECT, and patch the visible label.
 */
(function ($) {
	'use strict';

	function relabel($scope) {
		var $repeater = $scope.find('.elementor-repeater-fields-wrapper').filter(function () {
			return $(this).closest('.elementor-control-event_picks').length > 0;
		});
		if (!$repeater.length) return;

		$repeater.find('.elementor-repeater-row-tools .elementor-repeater-row-item-title, .elementor-repeater-row-handle-sortable, .elementor-repeater-row-item-title').each(function () {
			// Find this row's <select> and pick the selected option text.
			var $row = $(this).closest('.elementor-repeater-fields');
			var $sel = $row.find('select[data-setting="event_id"]');
			if (!$sel.length) return;
			var label = $sel.find('option:selected').text() || '';
			label = label.replace(/^\s*—\s*Select an event\s*—\s*$/, '');
			if (label) {
				$(this).text(label);
			}
		});
	}

	function hook() {
		if (!window.elementor || !window.elementor.hooks) return;
		elementor.hooks.addAction('panel/open_editor/widget/hk_lineup', function (panel, model, view) {
			var $scope = panel.$el;
			// Initial pass + small delay to let the repeater paint.
			relabel($scope);
			setTimeout(function () { relabel($scope); }, 100);

			// Re-run when the user opens or modifies a repeater row.
			$scope.on('change', 'select[data-setting="event_id"]', function () {
				setTimeout(function () { relabel($scope); }, 50);
			});
			// Re-run when sorted / added / removed.
			$scope.on('click', '.elementor-repeater-add, .elementor-repeater-row-tool', function () {
				setTimeout(function () { relabel($scope); }, 100);
			});
		});
	}

	$(window).on('elementor:init', hook);
})(jQuery);
