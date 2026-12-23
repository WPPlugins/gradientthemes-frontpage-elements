/**
 * Gradient Front Page Elements - Top Sales Banner Countdown & Dismissal (Vanilla JS).
 * No jQuery dependency. Handles cookie dismissal client-side to preserve page caching.
 */
(function () {
	'use strict';

	var COOKIE_NAME = 'fe_sales_banner_dismissed';
	var activeCleanup = null;

	function pad2(num) {
		var n = Math.max(0, Math.floor(num));
		return n < 10 ? '0' + n : String(n);
	}

	function hasDismissCookie() {
		return document.cookie.split(';').some(function (part) {
			return part.trim().indexOf(COOKIE_NAME + '=1') === 0;
		});
	}

	function setDismissCookie(hours) {
		var h = parseInt(hours, 10);
		if (isNaN(h) || h < 1) {
			h = 24;
		}
		var maxAge = h * 3600;
		var cookie = COOKIE_NAME + '=1; max-age=' + maxAge + '; path=/; SameSite=Lax';
		if (window.location.protocol === 'https:') {
			cookie += '; Secure';
		}
		document.cookie = cookie;
	}

	function setActiveHeight(px) {
		document.documentElement.style.setProperty('--fe-sb-active-height', Math.max(0, Math.round(px)) + 'px');
	}

	function hideBanner(banner) {
		banner.classList.add('is-hidden');
		banner.setAttribute('hidden', 'hidden');
		document.body.classList.remove('fe-sales-banner-visible');
		setActiveHeight(0);
	}

	function initSalesBanner() {
		if (typeof activeCleanup === 'function') {
			activeCleanup();
			activeCleanup = null;
		}

		var banner = document.getElementById('fe-sales-banner');
		if (!banner) {
			document.body.classList.remove('fe-sales-banner-visible', 'fe-sales-banner-sticky');
			setActiveHeight(0);
			return;
		}

		var isPreview = banner.getAttribute('data-preview') === '1';
		var isDismissible = banner.getAttribute('data-dismissible') === '1';
		var isSticky = banner.getAttribute('data-sticky') === '1';
		var cookieHours = banner.getAttribute('data-cookie-hours') || '24';
		var endSeconds = parseInt(banner.getAttribute('data-end') || '0', 10);
		var expiryAction = banner.getAttribute('data-expiry-action') || 'hide';
		var expiredMessage = banner.getAttribute('data-expired-message') || '';

		// Sync body classes for sticky header offsets (important during Customizer selective refresh).
		document.body.classList.toggle('fe-sales-banner-sticky', isSticky);

		// Respect cookie dismissal on frontend (bypassed inside Customizer preview).
		if (!isPreview && isDismissible && hasDismissCookie()) {
			hideBanner(banner);
			return;
		}

		document.body.classList.add('fe-sales-banner-visible');

		var syncHeight = function () {
			if (banner.classList.contains('is-hidden')) {
				setActiveHeight(0);
				return;
			}
			var rect = banner.getBoundingClientRect();
			setActiveHeight(rect.height);
		};
		syncHeight();

		var resizeObserver = null;
		if (typeof window.ResizeObserver === 'function') {
			resizeObserver = new window.ResizeObserver(syncHeight);
			resizeObserver.observe(banner);
		}
		window.addEventListener('resize', syncHeight, { passive: true });

		// Dismiss button handler.
		var dismissBtn = banner.querySelector('.fe-sales-banner__dismiss');
		var onDismiss = function () {
			if (!isPreview) {
				setDismissCookie(cookieHours);
			}
			hideBanner(banner);
		};
		if (dismissBtn) {
			dismissBtn.addEventListener('click', onDismiss);
		}

		// Countdown timer logic.
		var intervalId = null;
		var rafId = null;
		var countdownEl = banner.querySelector('.fe-sales-banner__countdown');
		var valueEls = countdownEl
			? {
					days: countdownEl.querySelector('[data-unit="days"]'),
					hours: countdownEl.querySelector('[data-unit="hours"]'),
					minutes: countdownEl.querySelector('[data-unit="minutes"]'),
					seconds: countdownEl.querySelector('[data-unit="seconds"]'),
				}
			: null;

		var stopTimer = function () {
			if (intervalId !== null) {
				window.clearInterval(intervalId);
				intervalId = null;
			}
			if (rafId !== null) {
				window.cancelAnimationFrame(rafId);
				rafId = null;
			}
		};

		var handleExpiry = function () {
			stopTimer();
			if (expiryAction === 'message') {
				banner.classList.add('is-expired');
				var textEl = banner.querySelector('.fe-sales-banner__text');
				if (textEl) {
					textEl.textContent = expiredMessage;
				} else if (expiredMessage) {
					var inner = banner.querySelector('.fe-sales-banner__inner');
					if (inner) {
						var span = document.createElement('span');
						span.className = 'fe-sales-banner__text';
						span.textContent = expiredMessage;
						inner.insertBefore(span, inner.firstChild);
					}
				}
				syncHeight();
			} else if (!isPreview) {
				hideBanner(banner);
			} else {
				// Inside Customizer preview, still reflect expired state clearly when "hide" is tested.
				hideBanner(banner);
			}
		};

		var updateCountdown = function () {
			if (!endSeconds || isNaN(endSeconds) || endSeconds <= 0) {
				return;
			}
			var nowMs = Date.now();
			var diffSec = Math.floor((endSeconds * 1000 - nowMs) / 1000);

			if (diffSec <= 0) {
				if (valueEls) {
					if (valueEls.days) valueEls.days.textContent = '00';
					if (valueEls.hours) valueEls.hours.textContent = '00';
					if (valueEls.minutes) valueEls.minutes.textContent = '00';
					if (valueEls.seconds) valueEls.seconds.textContent = '00';
				}
				handleExpiry();
				return;
			}

			if (valueEls) {
				var days = Math.floor(diffSec / 86400);
				var hours = Math.floor((diffSec % 86400) / 3600);
				var minutes = Math.floor((diffSec % 3600) / 60);
				var seconds = diffSec % 60;

				if (valueEls.days) valueEls.days.textContent = pad2(days);
				if (valueEls.hours) valueEls.hours.textContent = pad2(hours);
				if (valueEls.minutes) valueEls.minutes.textContent = pad2(minutes);
				if (valueEls.seconds) valueEls.seconds.textContent = pad2(seconds);
			}
		};

		var scheduleFrameUpdate = function () {
			if (rafId !== null) {
				window.cancelAnimationFrame(rafId);
			}
			rafId = window.requestAnimationFrame(function () {
				rafId = null;
				updateCountdown();
			});
		};

		var onVisibilityOrFocus = function () {
			if (document.visibilityState !== 'hidden') {
				scheduleFrameUpdate();
			}
		};

		if (endSeconds > 0) {
			updateCountdown();
			if (!banner.classList.contains('is-hidden') && !banner.classList.contains('is-expired')) {
				intervalId = window.setInterval(scheduleFrameUpdate, 1000);
				document.addEventListener('visibilitychange', onVisibilityOrFocus);
				window.addEventListener('focus', onVisibilityOrFocus);
			}
		}

		activeCleanup = function () {
			stopTimer();
			if (resizeObserver) {
				resizeObserver.disconnect();
			}
			window.removeEventListener('resize', syncHeight);
			document.removeEventListener('visibilitychange', onVisibilityOrFocus);
			window.removeEventListener('focus', onVisibilityOrFocus);
			if (dismissBtn) {
				dismissBtn.removeEventListener('click', onDismiss);
			}
		};
	}

	window.feSalesBannerInit = initSalesBanner;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initSalesBanner);
	} else {
		initSalesBanner();
	}
})();
