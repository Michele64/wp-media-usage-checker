/* Media Usage Checker – access log import (since 1.3.0)
 *
 * Reads log files (Apache/nginx, also .gz) in the browser, reduces them to requests in
 * uploads/ and sends only aggregated rows to the server. Neither
 * IP addresses nor user agents nor full referrer URLs leave the browser.
 */
(function (root) {
	'use strict';

	var MONTHS = { Jan: 0, Feb: 1, Mar: 2, Apr: 3, May: 4, Jun: 5, Jul: 6, Aug: 7, Sep: 8, Oct: 9, Nov: 10, Dec: 11 };
	var BOT_RE = /bot|crawl|spider|slurp|bingpreview|facebookexternalhit|preview|monitor|uptime|scan|headless|curl\/|wget|python|go-http|java\/|libwww|okhttp-bot|ahrefs|semrush|mj12|dotbot|petalbot|yandex|baidu|duckduck/i;
	var LINE_RE = /"(?:GET|HEAD) ([^\s"]+)[^"]*" (\d{3}) (?:\d+|-)(?: "([^"]*)" "([^"]*)")?/;
	var TS_RE = /\[(\d{1,2})\/([A-Za-z]{3})\/(\d{4}):(\d{2}):(\d{2}):(\d{2})/;
	var FLUSH_AT = 2000;

	/** Timestamp (seconds, the log's time zone is ignored) or 0. */
	function parseTs(line) {
		var m = TS_RE.exec(line);
		if (!m || !(m[2] in MONTHS)) { return 0; }
		return Math.floor(Date.UTC(+m[3], MONTHS[m[2]], +m[1], +m[4], +m[5], +m[6]) / 1000);
	}

	/** Host of a referrer, '' for "-" or empty. */
	function refHost(ref) {
		if (!ref || ref === '-') { return ''; }
		var m = /^[a-z][a-z0-9+.-]*:\/\/([^\/:?#]+)/i.exec(ref);
		return m ? m[1].toLowerCase() : '';
	}

	/**
	 * Parse a line. Returns null if it is not relevant
	 * (no request to uploads/, status not 200/206/304).
	 */
	function parseLine(line) {
		if (line.indexOf('uploads/') === -1) { return null; }
		var m = LINE_RE.exec(line);
		if (!m) { return null; }
		var status = m[2];
		if (status !== '200' && status !== '206' && status !== '304') { return null; }
		var path = m[1].split(/[?#]/)[0];
		if (path.indexOf('uploads/') === -1) { return null; }
		return {
			path: path,
			ref: refHost(m[3]),
			bot: BOT_RE.test(m[4] || '') ? 1 : 0,
			ts: parseTs(line)
		};
	}

	/** Sums up identical (path, referrer host, bot) combinations. */
	function Aggregator() {
		this.map = new Map();
	}
	Aggregator.prototype.add = function (e) {
		var key = e.path + '\t' + e.ref + '\t' + e.bot;
		var r = this.map.get(key);
		if (!r) {
			this.map.set(key, { path: e.path, ref: e.ref, bot: e.bot, n: 1, first: e.ts, last: e.ts });
			return;
		}
		r.n++;
		if (e.ts) {
			if (!r.first || e.ts < r.first) { r.first = e.ts; }
			if (e.ts > r.last) { r.last = e.ts; }
		}
	};
	Aggregator.prototype.size = function () { return this.map.size; };
	Aggregator.prototype.drain = function () {
		var rows = [];
		this.map.forEach(function (r) { rows.push([r.path, r.ref, r.bot, r.n, r.first, r.last]); });
		this.map.clear();
		return rows;
	};

	/** Reads a byte stream line by line; onChunk receives arrays of lines (awaited). */
	async function readLines(stream, onChunk) {
		var reader = stream.pipeThrough(new TextDecoderStream()).getReader();
		var carry = '';
		for (;;) {
			var res = await reader.read();
			if (res.done) { break; }
			carry += res.value;
			var parts = carry.split('\n');
			carry = parts.pop();
			if (parts.length) { await onChunk(parts); }
		}
		if (carry) { await onChunk([carry]); }
	}

	/**
	 * Process one file.
	 * hooks.send(rows) – aggregierte Zeilen senden (Promise)
	 * hooks.progress(lines) – optional
	 */
	async function importFile(file, hooks) {
		var stream = file.stream();
		if (/\.gz$/i.test(file.name)) {
			if (typeof DecompressionStream === 'undefined') { throw new Error('gz-unsupported'); }
			stream = stream.pipeThrough(new DecompressionStream('gzip'));
		}

		var agg = new Aggregator();
		var lines = 0, relevant = 0, min = 0, max = 0;
		var lastLine = '';

		function stamp(ts) {
			if (!ts) { return; }
			if (!min || ts < min) { min = ts; }
			if (ts > max) { max = ts; }
		}

		await readLines(stream, async function (chunk) {
			for (var i = 0; i < chunk.length; i++) {
				var line = chunk[i];
				if (!line) { continue; }
				lines++;
				lastLine = line;
				var e = parseLine(line);
				if (e) {
					relevant++;
					agg.add(e);
					stamp(e.ts);
				} else if (lines % 200 === 1) {
					stamp(parseTs(line)); // also record the time range without relevant hits
				}
			}
			if (agg.size() >= FLUSH_AT) { await hooks.send(agg.drain()); }
			if (hooks.progress) { hooks.progress(lines); }
		});

		stamp(parseTs(lastLine));
		if (agg.size()) { await hooks.send(agg.drain()); }
		return { lines: lines, relevant: relevant, min: min, max: max };
	}

	var api = { parseTs: parseTs, refHost: refHost, parseLine: parseLine, Aggregator: Aggregator, readLines: readLines, importFile: importFile };
	root.MVPLog = api;
	if (typeof module !== 'undefined' && module.exports) { module.exports = api; }

	/* ------------------------------ UI ------------------------------ */

	if (typeof document === 'undefined' || !root.mvpData) { return; }

	var cfg = root.mvpData;
	var i18n = cfg.i18n;
	var busy = false;

	function $(id) { return document.getElementById(id); }

	function format(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return str.replace(/%(\d+\$)?s/g, function (m, pos) {
			return args[pos ? parseInt(pos, 10) - 1 : i++];
		});
	}

	function post(data) {
		var fd = new FormData();
		fd.append('action', 'mvp_log');
		fd.append('nonce', cfg.nonce);
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.text(); })
			.then(function (txt) {
				var json;
				try { json = JSON.parse(txt); } catch (e) { throw new Error(txt.slice(0, 200)); }
				if (!json.success) { throw new Error(json.data && json.data.message ? json.data.message : i18n.error); }
				return json.data;
			});
	}

	function setStatus(text) { $('mvp-log-status').textContent = text; }

	function setBusy(on) {
		busy = on;
		$('mvp-log-start').disabled = on;
		$('mvp-log-reset').disabled = on;
	}

	async function run() {
		if (busy) { return; }
		var files = $('mvp-log-files').files;
		if (!files || !files.length) { setStatus(i18n.logPick); return; }

		setBusy(true);
		var totalLines = 0, totalRelevant = 0;
		try {
			for (var i = 0; i < files.length; i++) {
				var f = files[i];
				var sig = [f.name, f.size, f.lastModified].join('|');

				var begin = await post({ op: 'begin', sig: sig });
				if (begin.already) {
					setStatus(format(i18n.logSkip, f.name));
					continue;
				}

				var res = await importFile(f, {
					send: function (rows) { return post({ op: 'rows', payload: JSON.stringify({ rows: rows }) }); },
					progress: function (n) { setStatus(format(i18n.logReading, f.name, n.toLocaleString())); }
				});
				await post({ op: 'meta', sig: sig, lines: res.lines, min: res.min, max: res.max });
				totalLines += res.lines;
				totalRelevant += res.relevant;
			}
			setStatus(format(i18n.logDone, totalLines.toLocaleString(), totalRelevant.toLocaleString()));
			$('mvp-log-reset').style.display = '';
			document.dispatchEvent(new CustomEvent('mvp:reload'));
		} catch (err) {
			setStatus(err && err.message === 'gz-unsupported' ? i18n.logGz : i18n.logFail + ' ' + (err && err.message ? err.message : ''));
		}
		setBusy(false);
	}

	function resetLog() {
		if (!root.confirm(i18n.logConfirmReset)) { return; }
		post({ op: 'reset' }).then(function () {
			setStatus('');
			$('mvp-log-reset').style.display = 'none';
			document.dispatchEvent(new CustomEvent('mvp:reload'));
		}).catch(function (err) { setStatus(i18n.error + ' ' + err.message); });
	}

	document.addEventListener('DOMContentLoaded', function () {
		if (!$('mvp-log-start')) { return; }
		$('mvp-log-start').addEventListener('click', run);
		$('mvp-log-reset').addEventListener('click', resetLog);
	});
})(typeof window !== 'undefined' ? window : globalThis);
