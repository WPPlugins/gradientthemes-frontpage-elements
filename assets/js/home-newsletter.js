/**
 * Horizon Store - Contact & Newsletter AJAX forms.
 */
(function () {
	'use strict';

	var P = window.horizonStoreExtraParams || {};
	var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

	function setError(form, name, msg) {
		var el = form.querySelector('[data-error-for="' + name + '"]');
		var input = form.querySelector('[name="' + name + '"]');
		if (el) {
			el.textContent = msg || '';
		}
		if (input) {
			if (msg) {
				input.setAttribute('aria-invalid', 'true');
			} else {
				input.removeAttribute('aria-invalid');
			}
		}
	}

	function clearErrors(form) {
		form.querySelectorAll('[data-error-for]').forEach(function (el) {
			setError(form, el.getAttribute('data-error-for'), '');
		});
	}

	function setStatus(form, msg, type) {
		var el = form.querySelector('.tb-form__status');
		if (!el) {
			return;
		}
		el.textContent = msg || '';
		el.className = 'tb-form__status' + (type ? ' is-' + type : '');
	}

	function validate(form) {
		var ok = true;
		var firstBad = null;

		form.querySelectorAll('input[required], textarea[required]').forEach(function (input) {
			var v = input.value.trim();
			var msg = '';
			if (!v) {
				msg = P.required;
			} else if (input.type === 'email' && !EMAIL_RE.test(v)) {
				msg = P.email;
			} else if (input.name === 'message' && v.length < 10) {
				msg = P.short;
			}
			setError(form, input.name, msg);
			if (msg) {
				ok = false;
				firstBad = firstBad || input;
			}
		});

		if (firstBad) {
			firstBad.focus();
		}
		return ok;
	}

	function bind(form) {
		if (form.getAttribute('data-bound')) {
			return;
		}
		form.setAttribute('data-bound', '1');

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			clearErrors(form);
			setStatus(form, '', '');

			if (!validate(form)) {
				return;
			}

			var btn = form.querySelector('.tb-ajax-form__submit');
			var fd = new FormData(form);
			fd.append('action', form.getAttribute('data-tb-ajax'));
			fd.append('nonce', P.nonce);

			if (btn) {
				btn.disabled = true;
			}
			form.setAttribute('aria-busy', 'true');
			setStatus(form, P.sending, 'info');

			fetch(P.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function (res) {
					return res.json().catch(function () { return null; });
				})
				.then(function (res) {
					if (res && res.success) {
						form.reset();
						setStatus(form, res.data && res.data.message ? res.data.message : '', 'success');
						return;
					}
					var data = res && res.data ? res.data : {};
					if (data.errors) {
						Object.keys(data.errors).forEach(function (k) {
							setError(form, k, data.errors[k]);
						});
					}
					setStatus(form, data.message || P.error, 'error');
				})
				.catch(function () {
					setStatus(form, P.error, 'error');
				})
				.then(function () {
					if (btn) {
						btn.disabled = false;
					}
					form.removeAttribute('aria-busy');
				});
		});
	}

	function init() {
		document.querySelectorAll('form.tb-ajax-form').forEach(bind);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
