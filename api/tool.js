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
    '<header class="hero"><div class="wrap hero-inner"><div class="topbar">' +
    '<a class="brand" href="/">' + esc(opts.channelName) + '</a>' +
    '<div class="top-actions">' +
    '<button class="icon-btn" id="themeToggle" type="button" aria-label="Theme bodlao">🌙</button>' +
    '</div></div></div></header>' +
    '<main class="wrap detail"><a class="back" href="/">← Shob tool</a>' + opts.body + '</main>' +
    '<footer><div class="wrap footer-row"><span>© ' + new Date().getFullYear() + ' ' + esc(opts.channelName) + '</span></div></footer>' +
    '<div class="toast" id="toast" role="status" aria-live="polite"></div>' +
    '<script>' + opts.script + '</script>' +
    '</body></html>';
}

const CLIENT_SCRIPT = `
(function(){
  var toggle=document.getElementById('themeToggle');
  function sync(){if(toggle)toggle.textContent=document.documentElement.dataset.theme==='dark'?'☀️':'🌙';}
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
    var url=wrap.getAttribute('data-share-url');
    var title=wrap.getAttribute('data-share-title');
    wrap.querySelector('[data-share-toggle]').addEventListener('click',function(e){e.stopPropagation();menu.classList.toggle('open');});
    document.addEventListener('click',function(){menu.classList.remove('open');});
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
    '<img src="' + esc(/^https?:\/\//i.test(rawImage) ? rawImage : '/' + rawImage.replace(/^\//, '')) + '" alt="' + esc(tool.title) + '" onerror="this.onerror=null;this.src=\'/assets/placeholder.svg\'">' +
    '<div class="detail-body"><h1>' + esc(tool.title) + '</h1>';
  if (tool.description) body += '<p class="desc">' + esc(tool.description) + '</p>';

  const links = (tool.links || []).filter(function (l) { return l && l.url; });
  body += '<h2 class="section-title">Website Link</h2><div class="btn-row">';
  if (links.length) {
    links.forEach(function (l) {
      body += '<a class="btn primary" href="' + esc(l.url) + '" target="_blank" rel="noopener">' + esc(l.label || 'Open Link') + ' ↗</a>';
    });
  } else {
    body += '<span class="desc">Link ekhono add kora hoyni.</span>';
  }
  body += '</div>';

  const promos = (tool.promoCodes || []).filter(function (p) { return p && p.code; });
  if (promos.length) {
    body += '<h2 class="section-title">Promo Code</h2><div class="btn-row">';
    promos.forEach(function (p) {
      body += '<span class="promo">' + esc(p.code) +
        '<button type="button" data-promo="' + esc(p.code) + '">Copy</button></span>';
    });
    body += '</div>';
  }

  if (tool.videoUrl) {
    body += '<h2 class="section-title">Tutorial</h2><div class="btn-row">' +
      '<a class="btn" href="' + esc(tool.videoUrl) + '" target="_blank" rel="noopener">▶ Watch Tutorial</a></div>';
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
    '<button class="btn primary" type="button" data-share-toggle>↗ Share</button>' +
    '<div class="share-menu" data-share-menu>' +
    '<a href="https://wa.me/?text=' + enc(text + '\n' + shareUrl) + '" target="_blank" rel="noopener">WhatsApp</a>' +
    '<a href="https://www.facebook.com/sharer/sharer.php?u=' + enc(shareUrl) + '" target="_blank" rel="noopener">Facebook</a>' +
    '<a href="https://t.me/share/url?url=' + enc(shareUrl) + '&amp;text=' + enc(text) + '" target="_blank" rel="noopener">Telegram</a>' +
    '<a href="https://twitter.com/intent/tweet?text=' + enc(text) + '&amp;url=' + enc(shareUrl) + '" target="_blank" rel="noopener">X</a>' +
    '<a href="mailto:?subject=' + enc(text) + '&amp;body=' + enc(shareUrl) + '">Email</a>' +
    '<button type="button" data-copy-link>Link Copy</button>' +
    '<button type="button" data-copy-all="' + esc(allInfo) + '">Sob Info Copy</button>' +
    '<button type="button" data-native-share>More Apps…</button>' +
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
