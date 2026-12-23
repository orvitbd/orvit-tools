// Vercel serverless function: /tool/<custom-slug>
// Prottek tool er alada customized share link er jonno per-tool
// Open Graph / Twitter meta shoho detail page serve kore,
// jate WhatsApp/Facebook e share korle thik preview ashe.
const fs = require('fs');
const path = require('path');

function esc(s) {
  return String(s == null ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

async function loadData(req) {
  // 0) PHP hosting er live data (save korlei update), na pele niche fallback
  try {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), 2500);
    const r = await fetch('https://orvit.gt.tc/data.php', { signal: ctrl.signal });
    clearTimeout(timer);
    if (r.ok) {
      const d = await r.json();
      if (d && Array.isArray(d.tools)) return d;
    }
  } catch (e) { /* fallback niche */ }
  // 1) Deployment er sathe thaka storage.json (vercel.json includeFiles)
  try {
    const file = path.join(process.cwd(), 'storage.json');
    return JSON.parse(fs.readFileSync(file, 'utf8'));
  } catch (e) { /* fallback niche */ }
  // 2) Nijer domain thekei fetch
  const host = req.headers['x-forwarded-host'] || req.headers.host;
  const proto = req.headers['x-forwarded-proto'] || 'https';
  const res = await fetch(proto + '://' + host + '/storage.json');
  if (!res.ok) throw new Error('storage.json load hoyni');
  return res.json();
}

function page(opts) {
  return '<!DOCTYPE html>\n<html lang="bn" data-theme="light"><head>' +
    '<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">' +
    '<title>' + esc(opts.title) + '</title>' +
    '<meta name="description" content="' + esc(opts.description) + '">' +
    '<link rel="canonical" href="' + esc(opts.url) + '">' +
    '<meta property="og:type" content="website">' +
    '<meta property="og:title" content="' + esc(opts.title) + '">' +
    '<meta property="og:description" content="' + esc(opts.description) + '">' +
    '<meta property="og:url" content="' + esc(opts.url) + '">' +
    '<meta property="og:image" content="' + esc(opts.image) + '">' +
    '<meta name="twitter:card" content="summary_large_image">' +
    '<meta name="twitter:title" content="' + esc(opts.title) + '">' +
    '<meta name="twitter:description" content="' + esc(opts.description) + '">' +
    '<meta name="twitter:image" content="' + esc(opts.image) + '">' +
    '<link rel="icon" href="/assets/placeholder.svg" type="image/svg+xml">' +
    '<link rel="stylesheet" href="/assets/style.css">' +
    '<script>(function(){var t=localStorage.getItem("orvit-theme");if(!t){t=window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light";}document.documentElement.dataset.theme=t;})();</script>' +
    '</head><body>' +
    '<header class="hero hero-compact"><div class="wrap hero-inner"><div class="topbar">' +
    '<a class="brand" href="/">' + '<span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4.5 4.5 0 0 0-6 6L3 18l3 3 5.7-5.7a4.5 4.5 0 0 0 6-6L14 13l-3-3 3.7-3.7z"/></svg></span>' + '<span>' + esc(opts.channelName) + '</span></a>' +
    '<div class="top-actions">' +
    '<button class="icon-btn" id="themeToggle" type="button" aria-label="Dark theme on koro"><svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>' +
    '</div></div></div></header>' +
    '<main class="wrap detail"><a class="back" href="/"><span aria-hidden="true">←</span> Shob tool</a>' + opts.body + '</main>' +
    '<footer><div class="wrap footer-row"><span class="footer-brand">' + '<span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4.5 4.5 0 0 0-6 6L3 18l3 3 5.7-5.7a4.5 4.5 0 0 0 6-6L14 13l-3-3 3.7-3.7z"/></svg></span>' + '<span>' + esc(opts.channelName) + '</span></span>' +
    '<span>© ' + new Date().getFullYear() + ' ' + esc(opts.channelName) + '</span></div></footer>' +
    '<div class="toast" id="toast" role="status" aria-live="polite"></div>' +
    '<script>' + opts.script + '</script>' +
    '</body></html>';
}

const CLIENT_SCRIPT = `
(function(){
  var toggle=document.getElementById('themeToggle');
  function sync(){if(toggle)toggle.setAttribute('aria-label',document.documentElement.dataset.theme==='dark'?'Light theme on koro':'Dark theme on koro');}
  if(toggle){toggle.addEventListener('click',function(){var n=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=n;localStorage.setItem('orvit-theme',n);sync();});sync();}
  function toast(m){var el=document.getElementById('toast');el.textContent=m;el.classList.add('show');setTimeout(function(){el.classList.remove('show');},2200);}
  function copy(t,m){
    function done(){toast(m);}
    if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t).then(done).catch(fb);}else{fb();}
    function fb(){var ta=document.createElement('textarea');ta.value=t;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();try{document.execCommand('copy');done();}catch(e){toast('Copy kora jayni');}document.body.removeChild(ta);}
  }
  document.querySelectorAll('[data-promo]').forEach(function(b){b.addEventListener('click',function(){copy(b.getAttribute('data-promo'),'Promo code copy hoyeche');});});
  var wrap=document.querySelector('.share-wrap');
  if(wrap){
    var menu=wrap.querySelector('[data-share-menu]');
    var backdrop=wrap.querySelector('[data-share-backdrop]');
    var toggleBtn=wrap.querySelector('[data-share-toggle]');
    var url=wrap.getAttribute('data-share-url');
    var title=wrap.getAttribute('data-share-title');
    function setOpen(o){menu.classList.toggle('open',o);if(backdrop)backdrop.classList.toggle('open',o);toggleBtn.setAttribute('aria-expanded',o?'true':'false');}
    toggleBtn.addEventListener('click',function(e){e.stopPropagation();setOpen(!menu.classList.contains('open'));});
    menu.addEventListener('click',function(e){e.stopPropagation();});
    document.addEventListener('click',function(){setOpen(false);});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&menu.classList.contains('open')){setOpen(false);toggleBtn.focus();}});
    var cl=wrap.querySelector('[data-copy-link]');if(cl)cl.addEventListener('click',function(){copy(url,'Link copy hoyeche');});
    var ca=wrap.querySelector('[data-copy-all]');if(ca)ca.addEventListener('click',function(){copy(ca.getAttribute('data-copy-all'),'Sob info copy hoyeche');});
    var nb=wrap.querySelector('[data-native-share]');
    if(nb){if(navigator.share){nb.addEventListener('click',function(){navigator.share({title:title,text:title,url:url}).catch(function(){});});}else{nb.remove();}}
  }
})();
`;

module.exports = async function handler(req, res) {
  const host = req.headers['x-forwarded-host'] || req.headers.host || 'localhost';
  const proto = req.headers['x-forwarded-proto'] || 'https';
  const origin = proto + '://' + host;
  const slug = String((req.query && req.query.slug) || '').trim();

  let data;
  try {
    data = await loadData(req);
  } catch (e) {
    res.statusCode = 500;
    res.setHeader('Content-Type', 'text/html; charset=utf-8');
    res.end(page({
      title: 'Problem hoyeche — OrViT tOoLs',
      description: 'Data load kora jayni.',
      url: origin + '/tool/' + encodeURIComponent(slug),
      image: origin + '/assets/placeholder.svg',
      channelName: 'OrViT tOoLs',
      body: '<div class="empty">Data load kora jayni. Ektu pore abar try koro.</div>',
      script: CLIENT_SCRIPT
    }));
    return;
  }

  const channelName = (data.channel && data.channel.name) || 'OrViT tOoLs';
  const tools = Array.isArray(data.tools) ? data.tools : [];
  const tool = tools.filter(function (t) { return t.slug === slug; })[0];

  res.setHeader('Content-Type', 'text/html; charset=utf-8');
  res.setHeader('Cache-Control', 'public, s-maxage=60, stale-while-revalidate=300');

  if (!tool) {
    res.statusCode = 404;
    res.end(page({
      title: 'Tool pawa jayni — ' + channelName,
      description: 'Ei link er tool ta ekhon nai.',
      url: origin + '/tool/' + encodeURIComponent(slug),
      image: origin + '/assets/placeholder.svg',
      channelName: channelName,
      body: '<div class="empty">Ei tool ta pawa jayni. <a href="/">Shob tool dekho</a></div>',
      script: CLIENT_SCRIPT
    }));
    return;
  }

  const shareUrl = origin + '/tool/' + encodeURIComponent(tool.slug);
  const rawImage = tool.image || 'assets/placeholder.svg';
  const absImage = /^https?:\/\//i.test(rawImage)
    ? rawImage
    : origin + '/' + rawImage.replace(/^\//, '');
  const description = tool.description ||
    (tool.title + ' er website link ar promo code — ' + channelName);

  let body = '<article class="detail-card">' +
    '<div class="detail-media"><img src="' + esc(/^https?:\/\//i.test(rawImage) ? rawImage : '/' + rawImage.replace(/^\//, '')) + '" alt="' + esc(tool.title) + '" onerror="this.onerror=null;this.src=\'/assets/placeholder.svg\'"></div>' +
    '<div class="detail-body"><h1>' + esc(tool.title) + '</h1>';
  if (tool.description) body += '<p class="desc">' + esc(tool.description) + '</p>';

  const links = (tool.links || []).filter(function (l) { return l && l.url; });
  body += '<section class="section"><h2 class="section-title">Website Link</h2><div class="btn-row">';
  if (links.length) {
    links.forEach(function (l) {
      body += '<a class="btn primary" href="' + esc(l.url) + '" target="_blank" rel="noopener">' + esc(l.label || 'Open Link') + ' ↗</a>';
    });
  } else {
    body += '<span class="desc">Link ekhono add kora hoyni.</span>';
  }
  body += '</div></section>';

  const promos = (tool.promoCodes || []).filter(function (p) { return p && p.code; });
  if (promos.length) {
    body += '<section class="section"><h2 class="section-title">Promo Code</h2><div class="btn-row">';
    promos.forEach(function (p) {
      body += '<span class="promo">' + esc(p.code) +
        '<button type="button" data-promo="' + esc(p.code) + '">Copy</button></span>';
    });
    body += '</div></section>';
  }

  if (tool.videoUrl) {
    body += '<section class="section"><h2 class="section-title">Tutorial</h2><div class="btn-row">' +
      '<a class="btn" href="' + esc(tool.videoUrl) + '" target="_blank" rel="noopener">▶ Watch Tutorial</a></div></section>';
  }

  // Proper share menu — shudhu link copy na
  const text = tool.title + ' — ' + channelName;
  const enc = encodeURIComponent;
  const allInfo = [tool.title, shareUrl]
    .concat(links.map(function (l) { return (l.label || 'Link') + ': ' + l.url; }))
    .concat(promos.map(function (p) { return 'Promo code: ' + p.code; }))
    .concat(tool.videoUrl ? ['Tutorial: ' + tool.videoUrl] : [])
    .join('\n');

  body += '<div class="share-wrap" data-share-url="' + esc(shareUrl) + '" data-share-title="' + esc(text) + '">' +
    '<button class="btn primary" type="button" data-share-toggle aria-haspopup="true" aria-expanded="false">' +
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V4m0 0L8 8m4-4 4 4"/><path d="M5 13v6a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-6"/></svg>Share</button>' +
    '<div class="share-backdrop" data-share-backdrop></div>' +
    '<div class="share-menu" data-share-menu role="menu" aria-label="Share koro">' +
    '<a href="https://wa.me/?text=' + enc(text + '\n' + shareUrl) + '" target="_blank" rel="noopener" role="menuitem"><span class="share-ico ico-wa" aria-hidden="true">W</span>WhatsApp</a>' +
    '<a href="https://www.facebook.com/sharer/sharer.php?u=' + enc(shareUrl) + '" target="_blank" rel="noopener" role="menuitem"><span class="share-ico ico-fb" aria-hidden="true">f</span>Facebook</a>' +
    '<a href="https://t.me/share/url?url=' + enc(shareUrl) + '&amp;text=' + enc(text) + '" target="_blank" rel="noopener" role="menuitem"><span class="share-ico ico-tg" aria-hidden="true">✈</span>Telegram</a>' +
    '<a href="https://twitter.com/intent/tweet?text=' + enc(text) + '&amp;url=' + enc(shareUrl) + '" target="_blank" rel="noopener" role="menuitem"><span class="share-ico ico-x" aria-hidden="true">𝕏</span>X</a>' +
    '<a href="mailto:?subject=' + enc(text) + '&amp;body=' + enc(shareUrl) + '" role="menuitem"><span class="share-ico ico-mail" aria-hidden="true">✉</span>Email</a>' +
    '<button type="button" data-copy-link role="menuitem"><span class="share-ico ico-copy" aria-hidden="true">⧉</span>Link Copy</button>' +
    '<button type="button" data-copy-all="' + esc(allInfo) + '" role="menuitem"><span class="share-ico ico-copy" aria-hidden="true">☰</span>Sob Info Copy</button>' +
    '<button type="button" data-native-share role="menuitem"><span class="share-ico ico-more" aria-hidden="true">•••</span>More Apps…</button>' +
    '</div></div>';

  body += '</div></article>';

  res.statusCode = 200;
  res.end(page({
    title: tool.title + ' — ' + channelName,
    description: description,
    url: shareUrl,
    image: absImage,
    channelName: channelName,
    body: body,
    script: CLIENT_SCRIPT
  }));
};
