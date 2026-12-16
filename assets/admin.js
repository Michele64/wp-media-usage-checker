/* Media Usage Checker – admin script (see plugin header for the version) */
(function () {
	'use strict';

	var cfg = window.mvpData;
	if (!cfg) { return; }

	var i18n = cfg.i18n;
	var $ = function (id) { return document.getElementById(id); };
	var running = false;
	var sel = {}; // selected IDs across all pages
	var dropIds = [];
	var allIds = [];
	var hitIds = {};
	var state = { page: 1, pages: 1, orderby: 'date', order: 'desc' };
	var searchTimer = null;

	function format(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return str.replace(/%(\d+\$)?s/g, function (m, pos) {
			var idx = pos ? parseInt(pos, 10) - 1 : i++;
			return args[idx];
		});
	}

	function post(action, data) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('nonce', cfg.nonce);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });

		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.text(); })
			.then(function (txt) {
				var json;
				try { json = JSON.parse(txt); } catch (e) { throw new Error(txt.slice(0, 200)); }
				if (!json.success) {
					throw new Error(json.data && json.data.message ? json.data.message : i18n.error);
				}
				return json.data;
			});
	}

	/* ---------------------------- Scan ---------------------------- */

	function setRunning(on) {
		running = on;
		$('mvp-start').disabled = on;
		$('mvp-reset').disabled = on;
		$('mvp-progress').hidden = !on && $('mvp-bar').style.width !== '100%';
		if (on) { $('mvp-start').textContent = i18n.running; }
	}

	function progress(d) {
		$('mvp-bar').style.width = d.pct + '%';
		$('mvp-label').textContent = d.label;
	}

	function step(phase, cursor, max, tries, flags) {
		var payload = { phase: phase, cursor: cursor, max: max, revisions: flags.revisions, strict: flags.strict, frontend: flags.frontend };

		post('mvp_scan', payload).then(function (d) {
			progress(d);
			if (d.finished) {
				finish();
				return;
			}
			step(d.phase, d.cursor, d.max, 0, flags);
		}).catch(function (err) {
			if (tries < 3) {
				$('mvp-label').textContent = i18n.retrying;
				setTimeout(function () { step(phase, cursor, max, tries + 1, flags); }, 1500 * (tries + 1));
			} else {
				fail(err);
			}
		});
	}

	function start() {
		if (running) { return; }
		var flags = {
			revisions: $('mvp-rev').checked ? 1 : 0,
			strict: $('mvp-strict').checked ? 1 : 0,
			frontend: $('mvp-frontend').checked ? 1 : 0
		};
		$('mvp-bar').style.width = '0%';
		$('mvp-label').textContent = '';
		$('mvp-progress').hidden = false;
		setRunning(true);
		step('index', 0, 0, 0, flags);
	}

	function finish() {
		running = false;
		$('mvp-start').disabled = false;
		$('mvp-reset').disabled = false;
		$('mvp-start').textContent = i18n.rescan;
		$('mvp-reset').style.display = '';
		$('mvp-label').textContent = i18n.done;
		$('mvp-results').hidden = false;
		state.page = 1;
		loadResults();
	}

	function fail(err) {
		running = false;
		$('mvp-start').disabled = false;
		$('mvp-reset').disabled = false;
		$('mvp-start').textContent = i18n.start;
		$('mvp-label').textContent = i18n.error + ' ' + (err && err.message ? err.message : '');
	}

	/* -------------------------- Ergebnisse ------------------------- */

	function filters() {
		return {
			filter: $('mvp-f-filter').value,
			type: $('mvp-f-type').value,
			search: $('mvp-f-search').value,
			hits: $('mvp-f-hits').value,
			access: $('mvp-f-access').value
		};
	}

	function updateBulk() {
		var f = $('mvp-f-filter').value;
		$('mvp-table').setAttribute('data-filter', f);
		$('mvp-b-move').style.display = f === 'unused' ? '' : 'none';
		$('mvp-b-restore').style.display = f === 'quarantine' ? '' : 'none';
		$('mvp-b-purge').style.display = f === 'quarantine' ? '' : 'none';
		$('mvp-b-dlpurge').style.display = f === 'quarantine' ? '' : 'none';
	}

	function updateDrop() {
		var show = $('mvp-f-filter').value === 'unused' && dropIds.length > 0;
		$('mvp-b-drop').style.display = show ? '' : 'none';
		$('mvp-drop-n').textContent = String(dropIds.length);
	}

	function markSorted() {
		Array.prototype.forEach.call(document.querySelectorAll('.mvp-sortable'), function (th) {
			var active = th.getAttribute('data-sort') === state.orderby;
			th.setAttribute('aria-sort', active ? (state.order === 'asc' ? 'ascending' : 'descending') : 'none');
			th.classList.toggle('mvp-sorted', active);
			th.classList.toggle('mvp-sorted-asc', active && state.order === 'asc');
			th.classList.toggle('mvp-sorted-desc', active && state.order === 'desc');
		});
	}

	function sortBy(e) {
		var th = e.currentTarget.parentNode;
		var key = th.getAttribute('data-sort');
		if (state.orderby === key) {
			state.order = state.order === 'asc' ? 'desc' : 'asc';
		} else {
			state.orderby = key;
			// Date and status: descending first, text and size: ascending.
			state.order = (key === 'date' || key === 'size' || key === 'status') ? 'desc' : 'asc';
		}
		state.page = 1;
		loadResults();
	}

	function selectedIds() {
		return Object.keys(sel);
	}

	function updateSelInfo() {
		var n = selectedIds().length;
		$('mvp-sel-info').textContent = n ? format(i18n.selected, n, allIds.length) : '';
		$('mvp-all').checked = allIds.length > 0 && n === allIds.length;
		$('mvp-all').indeterminate = n > 0 && n < allIds.length;
	}

	function clearSel() {
		sel = {};
		updateSelInfo();
	}

	function applySelToRows() {
		Array.prototype.forEach.call(document.querySelectorAll('.mvp-cb'), function (c) { c.checked = !!sel[c.value]; });
		updateSelInfo();
	}

	function chunks(arr, n) {
		var out = [];
		for (var i = 0; i < arr.length; i += n) { out.push(arr.slice(i, i + n)); }
		return out;
	}

	function bulk(e) {
		var op = e.currentTarget.getAttribute('data-op');
		var ids = selectedIds();
		var msg = $('mvp-bulk-msg');
		if (!ids.length) { msg.textContent = i18n.nothing; return; }

		var question = op === 'quarantine' ? i18n.confirmMove : (op === 'restore' ? i18n.confirmBack : i18n.confirmPurge);
		if (op === 'purge' && i18n.purgeHint) { question += '\n\n' + i18n.purgeHint; }
		if (!window.confirm(question)) { return; }

		if (op === 'quarantine') {
			var withHits = ids.some(function (id) { return !!hitIds[id]; });
			if (withHits && !window.confirm(i18n.confirmHits)) { return; }
		}

		runOp(op, ids);
	}

	/* Downloads the selection as a ZIP, then (after a second confirmation) deletes it. */
	function downloadThenPurge() {
		var ids = selectedIds();
		var msg = $('mvp-bulk-msg');
		if (!ids.length) { msg.textContent = i18n.nothing; return; }
		if (ids.length > 500) { msg.textContent = i18n.dlTooMany; return; }
		if (!window.confirm(i18n.dlConfirm)) { return; }

		var token = String(Date.now()) + Math.floor(Math.random() * 1000);
		var name = 'mvp-dl-frame';
		var frame = document.getElementById(name);
		if (!frame) {
			frame = document.createElement('iframe');
			frame.id = name;
			frame.name = name;
			frame.style.display = 'none';
			document.body.appendChild(frame);
		}
		var form = document.createElement('form');
		form.method = 'POST';
		form.action = cfg.exportUrl;
		form.target = name;
		form.style.display = 'none';
		function field(k, v) {
			var i = document.createElement('input');
			i.type = 'hidden'; i.name = k; i.value = v;
			form.appendChild(i);
		}
		field('action', 'mvp_download');
		field('_wpnonce', cfg.downloadNonce);
		field('token', token);
		ids.forEach(function (id) { field('ids[]', id); });
		document.body.appendChild(form);
		msg.textContent = i18n.dlWaiting;
		$('mvp-b-dlpurge').disabled = true;
		form.submit();
		document.body.removeChild(form);

		var waited = 0;
		var timer;
		// An error page (instead of a file) loads into the frame: stop at once, nothing is deleted.
		frame.onload = function () {
			var url = '';
			try { url = frame.contentDocument ? String(frame.contentDocument.URL) : ''; } catch (err) { url = ''; }
			if (url && 'about:blank' !== url && document.cookie.indexOf('mvp_dl_' + token + '=') === -1) {
				clearInterval(timer);
				$('mvp-b-dlpurge').disabled = false;
				msg.textContent = i18n.dlFailed;
			}
		};
		timer = setInterval(function () {
			waited += 1;
			if (document.cookie.indexOf('mvp_dl_' + token + '=') !== -1) {
				clearInterval(timer);
				document.cookie = 'mvp_dl_' + token + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
				$('mvp-b-dlpurge').disabled = false;
				// Short pause so that the browser can start saving the file.
				setTimeout(function () {
					if (window.confirm(i18n.dlDelete)) {
						runOp('purge', ids);
					} else {
						msg.textContent = '';
					}
				}, 800);
			} else if (waited > 600) {
				clearInterval(timer);
				$('mvp-b-dlpurge').disabled = false;
				msg.textContent = i18n.dlFailed;
			}
		}, 1000);
	}

	/* Deletes only the entries of non-movable candidates (duplicates, missing files). */
	function dropEntries(ids, all) {
		if (!ids.length) { return; }
		if (!window.confirm(all ? i18n.confirmDropAll : i18n.confirmDrop)) { return; }
		runOp('dropentry', ids);
	}

	function runOp(op, ids) {
		var msg = $('mvp-bulk-msg');
		var total = { ok: 0, fail: [] };
		var parts = chunks(ids, 25);

		function send(i) {
			if (i >= parts.length) { return Promise.resolve(); }
			msg.textContent = i18n.loading + ' (' + Math.min(i * 25, ids.length) + '/' + ids.length + ')';
			var fd = new FormData();
			fd.append('action', 'mvp_action');
			fd.append('nonce', cfg.nonce);
			fd.append('op', op);
			parts[i].forEach(function (id) { fd.append('ids[]', id); });
			return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function (r) { return r.text(); })
				.then(function (txt) {
					var json;
					try { json = JSON.parse(txt); } catch (err) { throw new Error(txt.slice(0, 200)); }
					if (!json.success) { throw new Error(json.data && json.data.message ? json.data.message : i18n.error); }
					total.ok += json.data.ok;
					total.fail = total.fail.concat(json.data.fail);
					return send(i + 1);
				});
		}

		send(0).then(function () {
			var text = format(i18n.result, total.ok, total.fail.length);
			if (total.fail.length) {
				text += ' – ' + total.fail.map(function (f) { return '#' + f.id + ': ' + f.message; }).join('; ');
			}
			msg.textContent = text;
			clearSel();
			loadResults(true);
		}).catch(function (err) {
			msg.textContent = i18n.error + ' ' + (err && err.message ? err.message : '');
			clearSel();
			loadResults(true);
		});
	}

	function loadResults(keepMessage) {
		var f = filters();
		updateBulk();
		if (keepMessage !== true) { $('mvp-bulk-msg').textContent = ''; }
		$('mvp-rows').innerHTML = '<tr><td colspan="9">' + i18n.loading + '</td></tr>';

		post('mvp_results', { filter: f.filter, type: f.type, search: f.search, hits: f.hits, access: f.access, page: state.page, orderby: state.orderby, order: state.order }).then(function (d) {
			state.page = d.page;
			state.pages = d.pages;
			$('mvp-rows').innerHTML = d.rows;
			allIds = (d.ids || []).map(String);
			dropIds = (d.dropids || []).map(String);
			updateDrop();
			hitIds = {};
			(d.hitids || []).forEach(function (id) { hitIds[id] = true; });
			Object.keys(sel).forEach(function (id) { if (allIds.indexOf(id) === -1) { delete sel[id]; } });
			applySelToRows();
			$('mvp-summary').innerHTML = d.summary;
			$('mvp-pageinfo').textContent = format(i18n.page, d.page, d.pages) + ' · ' + format(i18n.entries, d.total);
			markSorted();
			$('mvp-prev').disabled = d.page <= 1;
			$('mvp-next').disabled = d.page >= d.pages;
		}).catch(function (err) {
			$('mvp-rows').innerHTML = '';
			var td = document.createElement('td');
			td.colSpan = 9;
			td.textContent = i18n.error + ' ' + (err && err.message ? err.message : '');
			var tr = document.createElement('tr');
			tr.appendChild(td);
			$('mvp-rows').appendChild(tr);
		});
	}

	function exportCsv(e) {
		e.preventDefault();
		var f = filters();
		var q = new URLSearchParams({
			action: 'mvp_export',
			_wpnonce: cfg.exportNonce,
			filter: f.filter,
			type: f.type,
			search: f.search,
			hits: f.hits,
			access: f.access,
			orderby: state.orderby,
			order: state.order
		});
		window.location.href = cfg.exportUrl + '?' + q.toString();
	}

	function reset() {
		if (!window.confirm(i18n.confirmReset)) { return; }
		post('mvp_reset', {}).then(function () {
			$('mvp-results').hidden = true;
			$('mvp-reset').style.display = 'none';
			$('mvp-progress').hidden = true;
			$('mvp-bar').style.width = '0%';
			$('mvp-start').textContent = i18n.start;
		}).catch(fail);
	}

	function saveSettings() {
		var msg = $('mvp-s-msg');
		msg.textContent = i18n.loading;
		post('mvp_settings', {
			months: $('mvp-s-months').value,
			basis: $('mvp-s-basis').value,
			auto: $('mvp-s-auto').checked ? 1 : 0,
			auto_interval: $('mvp-s-interval').value,
			auto_limit: $('mvp-s-limit').value
		}).then(function (d) {
			$('mvp-s-months').value = d.months;
			$('mvp-s-basis').value = d.basis;
			$('mvp-s-limit').value = d.auto_limit;
			msg.textContent = i18n.settingsSaved;
			if (!$('mvp-results').hidden) { loadResults(true); }
		}).catch(function (err) {
			msg.textContent = i18n.error + ' ' + (err && err.message ? err.message : '');
		});
	}

	/* ----------------------------- Init ---------------------------- */

	document.addEventListener('DOMContentLoaded', function () {
		$('mvp-start').addEventListener('click', start);
		$('mvp-reset').addEventListener('click', reset);
		$('mvp-export').addEventListener('click', exportCsv);
		['mvp-b-move', 'mvp-b-restore', 'mvp-b-purge'].forEach(function (id) {
			$(id).addEventListener('click', bulk);
		});
		$('mvp-b-dlpurge').addEventListener('click', downloadThenPurge);
		$('mvp-b-drop').addEventListener('click', function () { dropEntries(dropIds.slice(), true); });
		$('mvp-rows').addEventListener('click', function (e) {
			var b = e.target.closest ? e.target.closest('.mvp-drop') : null;
			if (!b) { return; }
			e.preventDefault();
			dropEntries([b.getAttribute('data-id')], false);
		});
		$('mvp-all').addEventListener('change', function (e) {
			sel = {};
			if (e.target.checked) { allIds.forEach(function (id) { sel[id] = true; }); }
			applySelToRows();
		});
		$('mvp-rows').addEventListener('change', function (e) {
			if (!e.target.classList.contains('mvp-cb')) { return; }
			if (e.target.checked) { sel[e.target.value] = true; } else { delete sel[e.target.value]; }
			updateSelInfo();
		});
		if ($('mvp-updraft')) {
			$('mvp-updraft').addEventListener('change', function (e) {
				var on = e.target.checked;
				post('mvp_updraft', { on: on ? 1 : 0 }).then(function (d) {
					$('mvp-updraft').checked = !!d.on;
					$('mvp-updraft-msg').textContent = d.on ? i18n.updraftOn : i18n.updraftOff;
				}).catch(function (err) {
					$('mvp-updraft').checked = !on;
					$('mvp-updraft-msg').textContent = i18n.error + ' ' + (err && err.message ? err.message : '');
				});
			});
		}
		if ($('mvp-updraft-backup')) {
			$('mvp-updraft-backup').addEventListener('click', function (e) {
				var b = e.target;
				b.disabled = true;
				post('mvp_updraft_backup', {}).then(function (d) {
					$('mvp-updraft-backup-msg').textContent = d.running ? i18n.backupRunning : i18n.backupStarted;
					setTimeout(function () { b.disabled = false; }, 5000);
				}).catch(function (err) {
					b.disabled = false;
					$('mvp-updraft-backup-msg').textContent = i18n.error + ' ' + (err && err.message ? err.message : '');
				});
			});
		}
		updateBulk();
		Array.prototype.forEach.call(document.querySelectorAll('.mvp-sort'), function (b) {
			b.addEventListener('click', sortBy);
		});
		markSorted();

		['mvp-f-filter', 'mvp-f-type', 'mvp-f-hits', 'mvp-f-access'].forEach(function (id) {
			$(id).addEventListener('change', function () { state.page = 1; clearSel(); loadResults(); });
		});
		$('mvp-f-search').addEventListener('input', function () {
			clearTimeout(searchTimer);
			searchTimer = setTimeout(function () { state.page = 1; clearSel(); loadResults(); }, 350);
		});
		document.addEventListener('mvp:reload', function () { loadResults(true); });
		$('mvp-prev').addEventListener('click', function () {
			if (state.page > 1) { state.page--; loadResults(); }
		});
		$('mvp-next').addEventListener('click', function () {
			if (state.page < state.pages) { state.page++; loadResults(); }
		});

		$('mvp-s-save').addEventListener('click', saveSettings);

		if (cfg.hasResults) { loadResults(); }
	});
})();
