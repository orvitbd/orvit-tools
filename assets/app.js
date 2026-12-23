(function () {
  'use strict';

  var PLACEHOLDER = 'assets/placeholder.svg';

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function toast(msg) {
    var el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    setTimeout(function () { el.classList.remove('show'); }, 2200);
  }

  function copyText(text, msg) {
    function done() { toast(msg || 'Copy hoyeche'); }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done).catch(function () { fallback(); });
    } else { fallback(); }
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { toast('Copy kora jayni'); }
      document.body.removeChild(ta);
    }
  }

  /* ---------- Theme ---------- */
  var toggle = document.getElementById('themeToggle');
  function syncToggle() {
    if (toggle) toggle.setAttribute('aria-label',
      document.documentElement.dataset.theme === 'dark' ? 'Light theme on koro' : 'Dark theme on koro');
  }
  if (toggle) {
    toggle.addEventListener('click', function () {
      var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      localStorage.setItem('orvit-theme', next);
      syncToggle();
    });
    syncToggle();
  }

  var yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  /* ---------- Data load ---------- */
  var REMOTE_DATA = 'https://orvit.gt.tc/data.php';
  function fetchJson(url, timeoutMs) {
    var ctrl = ('AbortController' in window) ? new AbortController() : null;
    var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, timeoutMs) : null;
    return fetch(url, { cache: 'no-cache', signal: ctrl ? ctrl.signal : undefined })
      .then(function (r) {
        if (timer) clearTimeout(timer);
        if (!r.ok) throw new Error('load hoyni: ' + r.status);
        return r.json();
      })
      .then(function (data) {
        if (!data || !Array.isArray(data.tools)) throw new Error('data thik nai');
        return data;
      })
      .catch(function (e) { if (timer) clearTimeout(timer); throw e; });
  }
  function loadData() {
    // Prothome PHP hosting er live data, na pele local storage.json fallback
    return fetchJson(REMOTE_DATA, 2500).catch(function () {
      return fetchJson('storage.json', 8000);
    });
  }

  function applyChannel(data) {
    var ch = data.channel || {};
    var seo = data.seo || {};
    if (ch.name) {
      ['brandName', 'footerName', 'footerName2'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.textContent = ch.name;
      });
    }
    [['channelEyebrow', ch.eyebrow], ['channelHeadline', ch.headline],
     ['channelLead', ch.lead], ['channelTagline', ch.tagline]].forEach(function (pair) {
      var el = document.getElementById(pair[0]);
      if (el && pair[1]) el.textContent = pair[1];
    });
    if (seo.title) document.title = seo.title;
    if (ch.banner) {
      var hero = document.getElementById('hero');
      if (hero) hero.style.backgroundImage = 'url("' + ch.banner.replace(/"/g, '%22') + '")';
    }
    var yt = document.getElementById('youtubeBtn');
    if (yt && ch.youtubeUrl) { yt.href = ch.youtubeUrl; yt.hidden = false; }
  }

  function toolUrl(tool) {
    // Prottek tool er alada customized share link
    return location.origin + '/tool/' + encodeURIComponent(tool.slug || tool.id || '');
  }

  function isLocalPreview() {
    return location.protocol === 'file:' ||
      location.hostname === 'localhost' || location.hostname === '127.0.0.1';
  }

  /* ---------- Homepage: shudhu image + title ---------- */
  function renderHome(data) {
    var grid = document.getElementById('toolsGrid');
    var empty = document.getElementById('emptyState');
    var loading = document.getElementById('loading');
    var search = document.getElementById('searchInput');
    if (!grid) return;
    if (loading) loading.hidden = true;
    var tools = Array.isArray(data.tools) ? data.tools : [];

    function draw(list) {
      grid.innerHTML = list.map(function (t) {
        var href = isLocalPreview()
          ? 'tool.html?slug=' + encodeURIComponent(t.slug || '')
          : '/tool/' + encodeURIComponent(t.slug || '');
        return '<a class="card" href="' + esc(href) + '" aria-label="' + esc(t.title) + '">' +
          '<span class="card-media"><img src="' + esc(t.image || PLACEHOLDER) + '" alt="" loading="lazy" onerror="this.onerror=null;this.src=\'' + PLACEHOLDER + '\'"></span>' +
          '<h2>' + esc(t.title) + '</h2></a>';
      }).join('');
      if (empty) empty.hidden = list.length > 0;
    }
    draw(tools);

    if (search) {
      var clear = document.getElementById('searchClear');
      var applySearch = function () {
        var q = search.value.trim().toLowerCase();
        if (clear) clear.classList.toggle('show', !!q);
        draw(tools.filter(function (t) {
          return !q || (t.title || '').toLowerCase().indexOf(q) !== -1 ||
            (t.description || '').toLowerCase().indexOf(q) !== -1;
        }));
      };
      search.addEventListener('input', applySearch);
      if (clear) clear.addEventListener('click', function () {
        search.value = ''; applySearch(); search.focus();
      });
    }
  }

  /* ---------- Share menu (shudhu link copy na) ---------- */
  function shareMenuHtml(tool) {
    var url = toolUrl(tool);
    var text = tool.title + ' — OrViT tOoLs';
    var enc = encodeURIComponent;
    var items = [
      ['WhatsApp', 'ico-wa', 'W', 'https://wa.me/?text=' + enc(text + '\n' + url)],
      ['Facebook', 'ico-fb', 'f', 'https://www.facebook.com/sharer/sharer.php?u=' + enc(url)],
      ['Telegram', 'ico-tg', '✈', 'https://t.me/share/url?url=' + enc(url) + '&text=' + enc(text)],
      ['X', 'ico-x', '𝕏', 'https://twitter.com/intent/tweet?text=' + enc(text) + '&url=' + enc(url)],
      ['Email', 'ico-mail', '✉', 'mailto:?subject=' + enc(text) + '&body=' + enc(url)]
    ];
    var html = '<div class="share-wrap">' +
      '<button class="btn primary" type="button" data-share-toggle aria-haspopup="true" aria-expanded="false">' +
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V4m0 0L8 8m4-4 4 4"/><path d="M5 13v6a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-6"/></svg>Share</button>' +
      '<div class="share-backdrop" data-share-backdrop></div>' +
      '<div class="share-menu" data-share-menu role="menu" aria-label="Share koro">';
    items.forEach(function (it) {
      html += '<a href="' + esc(it[3]) + '" target="_blank" rel="noopener" role="menuitem">' +
        '<span class="share-ico ' + it[1] + '" aria-hidden="true">' + it[2] + '</span>' + esc(it[0]) + '</a>';
    });
    html += '<button type="button" data-copy-link role="menuitem"><span class="share-ico ico-copy" aria-hidden="true">⧉</span>Link Copy</button>' +
      '<button type="button" data-copy-all role="menuitem"><span class="share-ico ico-copy" aria-hidden="true">☰</span>Sob Info Copy</button>';
    if (navigator.share) html += '<button type="button" data-native-share role="menuitem"><span class="share-ico ico-more" aria-hidden="true">•••</span>More Apps…</button>';
    html += '</div></div>';
    return html;
  }

  function bindShare(root, tool) {
    var wrap = root.querySelector('.share-wrap');
    if (!wrap) return;
    var menu = wrap.querySelector('[data-share-menu]');
    var backdrop = wrap.querySelector('[data-share-backdrop]');
    var toggleBtn = wrap.querySelector('[data-share-toggle]');
    function setOpen(open) {
      menu.classList.toggle('open', open);
      if (backdrop) backdrop.classList.toggle('open', open);
      toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    toggleBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      setOpen(!menu.classList.contains('open'));
    });
    menu.addEventListener('click', function (e) { e.stopPropagation(); });
    document.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.classList.contains('open')) { setOpen(false); toggleBtn.focus(); }
    });
    var url = toolUrl(tool);
    var copyLink = wrap.querySelector('[data-copy-link]');
    if (copyLink) copyLink.addEventListener('click', function () { copyText(url, 'Link copy hoyeche'); });
    var copyAll = wrap.querySelector('[data-copy-all]');
    if (copyAll) copyAll.addEventListener('click', function () {
      var lines = [tool.title, url];
      (tool.links || []).forEach(function (l) { if (l.url) lines.push((l.label || 'Link') + ': ' + l.url); });
      (tool.promoCodes || []).forEach(function (p) { if (p.code) lines.push('Promo code: ' + p.code); });
      if (tool.videoUrl) lines.push('Tutorial: ' + tool.videoUrl);
      copyText(lines.join('\n'), 'Sob info copy hoyeche');
    });
    var nativeBtn = wrap.querySelector('[data-native-share]');
    if (nativeBtn) nativeBtn.addEventListener('click', function () {
      navigator.share({ title: tool.title, text: tool.title + ' — OrViT tOoLs', url: url }).catch(function () {});
    });
  }

  /* ---------- Detail (tool.html fallback) ---------- */
  function renderDetail(data) {
    var box = document.getElementById('toolDetail');
    var loading = document.getElementById('loading');
    if (!box) return;
    if (loading) loading.hidden = true;
    var slug = new URLSearchParams(location.search).get('slug') || '';
    var tool = (data.tools || []).filter(function (t) { return t.slug === slug; })[0];
    if (!tool) {
      box.innerHTML = '<div class="empty">Ei tool ta pawa jayni. <a href="./">Shob tool dekho</a></div>';
      return;
    }
    document.title = tool.title + ' — ' + ((data.channel && data.channel.name) || 'OrViT tOoLs');

    var html = '<article class="detail-card">' +
      '<div class="detail-media"><img src="' + esc(tool.image || PLACEHOLDER) + '" alt="' + esc(tool.title) + '" onerror="this.onerror=null;this.src=\'' + PLACEHOLDER + '\'"></div>' +
      '<div class="detail-body"><h1>' + esc(tool.title) + '</h1>';
    if (tool.description) html += '<p class="desc">' + esc(tool.description) + '</p>';

    var links = (tool.links || []).filter(function (l) { return l && l.url; });
    html += '<section class="section"><h2 class="section-title">Website Link</h2><div class="btn-row">';
    if (links.length) {
      links.forEach(function (l) {
        html += '<a class="btn primary" href="' + esc(l.url) + '" target="_blank" rel="noopener">' + esc(l.label || 'Open Link') + ' ↗</a>';
      });
    } else {
      html += '<span class="desc">Link ekhono add kora hoyni.</span>';
    }
    html += '</div></section>';

    var promos = (tool.promoCodes || []).filter(function (p) { return p && p.code; });
    if (promos.length) {
      html += '<section class="section"><h2 class="section-title">Promo Code</h2><div class="btn-row">';
      promos.forEach(function (p) {
        html += '<span class="promo">' + esc(p.code) +
          '<button type="button" data-promo="' + esc(p.code) + '">Copy</button></span>';
      });
      html += '</div></section>';
    }

    if (tool.videoUrl) {
      html += '<section class="section"><h2 class="section-title">Tutorial</h2><div class="btn-row">' +
        '<a class="btn" href="' + esc(tool.videoUrl) + '" target="_blank" rel="noopener">▶ Watch Tutorial</a></div></section>';
    }

    html += shareMenuHtml(tool) + '</div></article>';
    box.innerHTML = html;

    box.querySelectorAll('[data-promo]').forEach(function (btn) {
      btn.addEventListener('click', function () { copyText(btn.getAttribute('data-promo'), 'Promo code copy hoyeche'); });
    });
    bindShare(box, tool);
  }

  loadData().then(function (data) {
    applyChannel(data);
    if (document.getElementById('toolsGrid')) renderHome(data);
    if (document.getElementById('toolDetail')) renderDetail(data);
  }).catch(function () {
    var loading = document.getElementById('loading');
    if (loading) loading.textContent = 'Data load kora jayni. Page ta refresh kore dekho.';
    var grid = document.getElementById('toolsGrid');
    if (grid) grid.innerHTML = '<div class="empty">Data load kora jayni. Page ta refresh kore dekho.</div>';
    var box = document.getElementById('toolDetail');
    if (box) box.innerHTML = '<div class="empty">Data load kora jayni. Page ta refresh kore dekho.</div>';
  });
})();
