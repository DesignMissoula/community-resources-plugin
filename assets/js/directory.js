/**
 * Community Resources directory: search, service tabs and filters.
 * Data comes from the JSON block the [community_resources] shortcode prints.
 */
(function () {
	'use strict';

	var esc = function (s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};
	var norm = function (s) {
		return String(s || '').toLowerCase().replace(/[^a-z0-9 ]/g, ' ');
	};
	var fmt = function (str, args) {
		return str.replace(/%(\d)\$s|%s/g, function (m, n) {
			return args[n ? n - 1 : 0];
		});
	};

	function init(root, index) {
		var cfg = JSON.parse(root.querySelector('.crd-data').textContent);
		var t = cfg.i18n;
		var $ = function (sel) { return root.querySelector(sel); };
		var q = $('.crd-q');
		var modeName = 'crd-mode-' + index;
		var modes = Object.assign({ all: t.everything }, cfg.services);

		$('.crd-modes').innerHTML = Object.keys(modes).map(function (k, i) {
			return '<label><input type="radio" name="' + modeName + '" value="' + esc(k) + '"' + (i ? '' : ' checked') + '><span>' + esc(modes[k]) + '</span></label>';
		}).join('');
		$('.crd-flags').innerHTML = Object.keys(cfg.features).map(function (k) {
			return '<label class="crd-chip"><input type="checkbox" value="' + esc(k) + '"><span>' + esc(cfg.features[k].label) + '</span></label>';
		}).join('');
		$('.crd-cats').innerHTML = Object.keys(cfg.cats).map(function (k) {
			return '<label class="crd-chip"><input type="checkbox" value="' + esc(k) + '"><span>' + esc(cfg.cats[k]) + '</span></label>';
		}).join('');

		var wordLists = Object.keys(cfg.words).map(function (k) {
			return [k, norm(cfg.words[k]).split(/\s+/).filter(Boolean)];
		});

		// Item types whose keywords match any word in the query.
		function matchCats(text) {
			var words = norm(text).split(/\s+/).filter(function (w) { return w.length > 1; });
			var hit = [];
			wordLists.forEach(function (entry) {
				var match = words.some(function (w) {
					return entry[1].some(function (x) {
						return x.indexOf(w) === 0 || (w.indexOf(x) === 0 && x.length > 3);
					});
				});
				if (match) hit.push(entry[0]);
			});
			return hit;
		}

		function checked(sel) {
			return Array.prototype.map.call(root.querySelectorAll(sel + ' input:checked'), function (e) { return e.value; });
		}

		function card(x) {
			var tags = x.s.filter(function (s) { return cfg.services[s]; }).map(function (s) {
				return '<b>' + esc(cfg.services[s]) + '</b>';
			}).concat(Object.keys(cfg.features).filter(function (f) { return x.f.indexOf(f) > -1; }).map(function (f) {
				return '<b class="k">' + esc(cfg.features[f].short) + '</b>';
			})).join('');
			var site = x.w ? '<a href="' + esc(x.w) + '" target="_blank" rel="noopener">' + esc(x.w.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '')) + '</a>' : '';
			var meta = [
				x.a && '<span>' + esc(x.a) + '</span>',
				x.p && '<span>' + esc(x.p) + '</span>',
				x.e && '<span><a href="mailto:' + esc(x.e) + '">' + esc(x.e) + '</a></span>',
				site && '<span>' + site + '</span>',
				x.h && '<span>' + esc(x.h) + '</span>'
			].filter(Boolean).join('') || '<span class="gap">' + esc(t.gap) + '</span>';
			var cats = x.c.filter(function (c) { return cfg.cats[c]; }).map(function (c) { return esc(cfg.cats[c]); });

			return '<article class="crd-card">' +
				'<div class="head"><h3><a href="' + esc(x.u) + '">' + esc(x.n) + '</a></h3>' +
				(x.lg ? '<img class="lg" src="' + esc(x.lg) + '" alt="' + esc(fmt(t.logo, [x.n])) + '" loading="lazy">' : '') + '</div>' +
				'<div class="svc">' + tags + '</div>' +
				(x.d ? '<p>' + esc(x.d) + '</p>' : '') +
				'<div class="meta">' + meta + '</div>' +
				(cats.length ? '<div class="cats"><strong>' + esc(t.items) + '</strong> ' + cats.join(', ') + '</div>' : '') +
				(x.x ? '<p class="flag"><b>' + esc(t.check) + '</b> ' + esc(x.x) + '</p>' : '') +
				'</article>';
		}

		function render() {
			var query = q.value.trim();
			var mode = (root.querySelector('input[name="' + modeName + '"]:checked') || {}).value || 'all';
			var fl = checked('.crd-flags');
			var cs = checked('.crd-cats');
			var qc = query ? matchCats(query) : [];
			var nq = norm(query);

			var r = cfg.items.filter(function (x) {
				return (mode === 'all' || x.s.indexOf(mode) > -1) &&
					fl.every(function (f) { return x.f.indexOf(f) > -1; }) &&
					(!cs.length || cs.some(function (c) { return x.c.indexOf(c) > -1; }));
			});
			if (query) {
				r = r.filter(function (x) {
					var textHit = norm(x.n + ' ' + (x.d || '')).indexOf(nq) > -1;
					var catHit = x.c.some(function (c) { return qc.indexOf(c) > -1; });
					var refused = x.no && norm(x.no).indexOf(nq) > -1;
					return (textHit || catHit) && !refused;
				});
			}
			var pri = function (x) { return x.f.indexOf(cfg.priority) > -1 ? 1 : 0; };
			r.sort(function (a, b) { return pri(b) - pri(a) || a.n.localeCompare(b.n); });

			$('.crd-heading').textContent = (query ? '“' + query + '”' : t.all) + (mode !== 'all' ? ' · ' + modes[mode] : '');
			$('.crd-count').textContent = fmt(t.count, [r.length, cfg.items.length]) +
				(qc.length ? ' · ' + fmt(t.matching, [qc.map(function (c) { return cfg.cats[c].toLowerCase(); }).join(', ')]) : '');
			$('.crd-grid').innerHTML = r.length ? r.map(card).join('') : '<div class="crd-empty">' + esc(t.empty) + '</div>';
		}

		$('.crd-sbox').addEventListener('submit', function (e) { e.preventDefault(); render(); });
		q.addEventListener('input', render);
		root.addEventListener('change', render);
		Array.prototype.forEach.call(root.querySelectorAll('.crd-try button'), function (b) {
			b.addEventListener('click', function () { q.value = b.dataset.q; render(); });
		});
		$('.crd-clear').addEventListener('click', function () {
			Array.prototype.forEach.call(root.querySelectorAll('.crd-filters input'), function (e) { e.checked = false; });
			q.value = '';
			root.querySelector('input[name="' + modeName + '"][value="all"]').checked = true;
			render();
		});
		render();
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('.crd'), init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
