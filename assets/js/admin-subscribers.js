/**
 * Gradient Front Page Elements - Newsletter Subscribers admin UI interactions.
 */
(function () {
	'use strict';

	var cfg = window.gtfeSubscribersAdmin || {};

	function formatMsg(template, value) {
		if (!template) {
			return '';
		}
		return template.replace(/%[sd]/, String(value));
	}

	function initAddToggle() {
		var toggleBtn = document.querySelector('.tb-toggle-add-form');
		var panel = document.getElementById('tb-add-subscriber-panel');
		if (!toggleBtn || !panel) {
			return;
		}

		toggleBtn.addEventListener('click', function () {
			var isHidden = panel.hasAttribute('hidden');
			if (isHidden) {
				panel.removeAttribute('hidden');
				toggleBtn.setAttribute('aria-expanded', 'true');
				var emailInput = document.getElementById('tb-add-email');
				if (emailInput) {
					emailInput.focus();
				}
			} else {
				panel.setAttribute('hidden', 'hidden');
				toggleBtn.setAttribute('aria-expanded', 'false');
			}
		});
	}

	function initDeleteConfirmations() {
		// Single-row delete confirmation.
		document.addEventListener('click', function (e) {
			var link = e.target.closest ? e.target.closest('a.tb-delete-subscriber') : null;
			if (!link) {
				return;
			}
			var email = link.getAttribute('data-email') || '';
			var msg = formatMsg(
				cfg.confirmDeleteOne || 'Permanently delete subscriber "%s"? This cannot be undone.',
				email
			);
			if (!window.confirm(msg)) {
				e.preventDefault();
			}
		});

		// Bulk action confirmation (and empty-selection guard).
		var form = document.getElementById('tb-subscribers-filter-form');
		if (!form) {
			return;
		}

		var lastClickedSubmit = null;
		form.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('input[type="submit"], button[type="submit"]') : null;
			if (btn) {
				lastClickedSubmit = btn;
			}
		});

		form.addEventListener('submit', function (e) {
			var bulkAction = '';
			if (lastClickedSubmit && lastClickedSubmit.id === 'doaction') {
				var topSelect = document.getElementById('bulk-action-selector-top');
				bulkAction = topSelect ? topSelect.value : '';
			} else if (lastClickedSubmit && lastClickedSubmit.id === 'doaction2') {
				var bottomSelect = document.getElementById('bulk-action-selector-bottom');
				bulkAction = bottomSelect ? bottomSelect.value : '';
			} else {
				// Ignore non-bulk submits (search box or Filter button).
				return;
			}

			lastClickedSubmit = null;

			if (!bulkAction || bulkAction === '-1') {
				return;
			}

			var checked = form.querySelectorAll('input[name="subscriber[]"]:checked');
			if (checked.length === 0) {
				e.preventDefault();
				window.alert(cfg.noSelection || 'Please select at least one subscriber first.');
				return;
			}

			if (bulkAction === 'bulk_delete') {
				var msg = formatMsg(
					cfg.confirmDeleteBulk || 'Permanently delete %d selected subscriber(s)? This cannot be undone.',
					checked.length
				);
				if (!window.confirm(msg)) {
					e.preventDefault();
				}
			}
		});
	}

	function init() {
		initAddToggle();
		initDeleteConfirmations();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
