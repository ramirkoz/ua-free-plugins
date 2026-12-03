(function () {
	'use strict';
	var cfg = window.KOZMIGAdmin || {};

	function post(action, data) {
		var body = new window.FormData();
		body.append('action', action);
		Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
		return window.fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) { return r.json(); });
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('form[data-kozmig-confirm]'), function (form) {
			form.addEventListener('submit', function (event) {
				if (!window.confirm(form.getAttribute('data-kozmig-confirm'))) { event.preventDefault(); }
			});
		});

		var dump = document.querySelector('[data-kozmig-dump]');
		if (dump) {
			var status = document.querySelector('[data-kozmig-dump-status]');
			dump.addEventListener('click', function () {
				dump.disabled = true;
				status.textContent = cfg.working || '';
				var step = function () {
					post('kozmig_dump_step', { nonce: cfg.dumpNonce, plan: dump.getAttribute('data-kozmig-dump') }).then(function (json) {
						if (!json || !json.success) {
							status.textContent = (json && json.data && json.data.message) || cfg.failed;
							dump.disabled = false;
							return;
						}
						var d = json.data;
						status.textContent = (d.table || '') + ' · ' + d.rows + ' ' + (cfg.rows || '') + ' · ' + Math.min(d.index + 1, d.tables) + '/' + d.tables;
						if (d.done) {
							status.textContent = cfg.done || 'Done.';
							window.location.reload();
						} else {
							step();
						}
					}).catch(function () { status.textContent = cfg.failed; dump.disabled = false; });
				};
				step();
			});
		}

		var links = document.querySelector('[data-kozmig-links]');
		if (links) {
			var linkStatus = document.querySelector('[data-kozmig-links-status]');
			var confirmInput = document.querySelector('[data-kozmig-links-confirm]');
			links.addEventListener('click', function () {
				links.disabled = true;
				var step = function () {
					post('kozmig_links_step', { nonce: cfg.linkNonce, confirm: confirmInput ? confirmInput.value : '' }).then(function (json) {
						if (!json || !json.success) {
							linkStatus.textContent = (json && json.data && json.data.message) || cfg.failed;
							links.disabled = false;
							return;
						}
						linkStatus.textContent = (cfg.changed || '') + ' ' + json.data.changed;
						if (!json.data.done) { step(); } else { linkStatus.textContent += ' · ' + (cfg.done || ''); }
					}).catch(function () { linkStatus.textContent = cfg.failed; links.disabled = false; });
				};
				step();
			});
		}
	});
}());
