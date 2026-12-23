/**
 * Gradient Front Page Elements - Top Sales Banner Customizer Live Preview (postMessage).
 */
(function (wp) {
	'use strict';

	if (!wp || !wp.customize) {
		return;
	}

	var api = wp.customize;
	var root = document.documentElement;

	var cssVarBindings = [
		{ setting: 'fe_sb_bg_color', prop: '--fe-sb-bg', unit: '' },
		{ setting: 'fe_sb_text_color', prop: '--fe-sb-text', unit: '' },
		{ setting: 'fe_sb_btn_bg_color', prop: '--fe-sb-btn-bg', unit: '' },
		{ setting: 'fe_sb_btn_text_color', prop: '--fe-sb-btn-text', unit: '' },
		{ setting: 'fe_sb_timer_bg_color', prop: '--fe-sb-timer-bg', unit: '' },
		{ setting: 'fe_sb_font_size_desktop', prop: '--fe-sb-font-desktop', unit: 'px' },
		{ setting: 'fe_sb_font_size_mobile', prop: '--fe-sb-font-mobile', unit: 'px' },
		{ setting: 'fe_sb_height_desktop', prop: '--fe-sb-height-desktop', unit: 'px' },
		{ setting: 'fe_sb_height_mobile', prop: '--fe-sb-height-mobile', unit: 'px' }
	];

	function getContrastText(hex) {
		var clean = String(hex || '').replace('#', '').trim();
		if (clean.length === 3) {
			clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
		}
		if (!/^[0-9a-fA-F]{6}$/.test(clean)) {
			return '#FFFFFF';
		}
		var r = parseInt(clean.substr(0, 2), 16) / 255;
		var g = parseInt(clean.substr(2, 2), 16) / 255;
		var b = parseInt(clean.substr(4, 2), 16) / 255;
		var toLin = function (c) {
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		};
		var lum = 0.2126 * toLin(r) + 0.7152 * toLin(g) + 0.0722 * toLin(b);
		return lum > 0.45 ? '#141414' : '#FFFFFF';
	}

	cssVarBindings.forEach(function (item) {
		api(item.setting, function (value) {
			value.bind(function (newVal) {
				if (newVal !== undefined && newVal !== null && newVal !== '') {
					root.style.setProperty(item.prop, String(newVal) + item.unit);
					if (item.setting === 'fe_sb_timer_bg_color') {
						root.style.setProperty('--fe-sb-timer-text', getContrastText(newVal));
					}
				}
			});
		});
	});

	if (api.selectiveRefresh) {
		api.selectiveRefresh.bind('partial-content-rendered', function (placement) {
			if (placement && placement.partial && placement.partial.id === 'fe_sales_banner_partial') {
				if (typeof window.feSalesBannerInit === 'function') {
					window.feSalesBannerInit();
				}
			}
		});
	}
})(window.wp);
