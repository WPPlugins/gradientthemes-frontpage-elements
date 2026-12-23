(function ($, api) {
	'use strict';

	var cfg = window.feRangeConfig || {};
	var defaults = cfg.defaults || {};
	var resetLabel = cfg.resetLabel || 'Default';

	function detectUnit($control) {
		var title = $control.find('.customize-control-title').text() || '';
		var m = title.match(/\((px|%|vh|vw|rem|em|ms|s)\)/i);
		return m ? m[1] : '';
	}

	function enhanceRangeControl(control) {
		if (!control || !control.container || !control.container.length) {
			return;
		}
		var $control = control.container;
		if ($control.data('feRangeInit')) {
			return;
		}
		var $input = $control.find('input[type="range"]').first();
		if (!$input.length) {
			return;
		}
		$control.data('feRangeInit', true);

		var unit = detectUnit($control);
		var hasDefault = Object.prototype.hasOwnProperty.call(defaults, control.id);
		var defaultVal = hasDefault ? String(defaults[control.id]) : null;

		var $row = $('<div class="fe-range-row"></div>');
		var $val = $('<span class="fe-range-val" aria-live="polite"></span>');
		var $reset = null;

		$input.wrap($row);
		$row = $input.parent('.fe-range-row');
		$row.append($val);

		if (hasDefault) {
			var titleText = resetLabel + ' (' + defaultVal + unit + ')';
			$reset = $(
				'<button type="button" class="fe-range-reset" title="' +
					titleText.replace(/"/g, '&quot;') +
					'" aria-label="' +
					titleText.replace(/"/g, '&quot;') +
					'"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span></button>'
			);
			$row.append($reset);
		}

		function updateUI(val) {
			var str = String(val);
			$val.text(str + unit);
			if ($reset) {
				$reset.toggleClass('is-default', str === defaultVal);
			}
		}

		updateUI($input.val());

		$input.on('input change', function () {
			updateUI($input.val());
		});

		if (control.setting && typeof control.setting.bind === 'function') {
			control.setting.bind(function (newVal) {
				updateUI(newVal);
			});
		}

		if ($reset) {
			$reset.on('click', function (e) {
				e.preventDefault();
				$input.val(defaultVal).trigger('input').trigger('change');
				if (control.setting && typeof control.setting.set === 'function') {
					control.setting.set(defaultVal);
				}
			});
		}
	}

	if (api && typeof api.bind === 'function') {
		api.bind('ready', function () {
			api.control.each(function (control) {
				if (control.params && control.params.type === 'range') {
					enhanceRangeControl(control);
				}
			});
		});
	}
})(jQuery, wp.customize);
