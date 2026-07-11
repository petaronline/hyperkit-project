/* HyperKit admin enhancements */
(function ($) {
	'use strict';

	$(function () {

		// --- Drag-and-drop on the upload page ---
		var $drop = $('.hk-dropzone');
		if ($drop.length) {
			var $input = $drop.find('input[type="file"]');

			$drop.on('dragover dragenter', function (e) {
				e.preventDefault();
				e.stopPropagation();
				$drop.addClass('is-dragover');
			});
			$drop.on('dragleave dragend drop', function (e) {
				e.preventDefault();
				e.stopPropagation();
				$drop.removeClass('is-dragover');
			});
			$drop.on('drop', function (e) {
				if (e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files.length) {
					$input[0].files = e.originalEvent.dataTransfer.files;
					$drop.find('.hk-dropzone__text strong').text(
						e.originalEvent.dataTransfer.files[0].name
					);
				}
			});

			$input.on('change', function () {
				if (this.files && this.files[0]) {
					$drop.find('.hk-dropzone__text strong').text(this.files[0].name);
				}
			});
		}

	});
})(jQuery);
