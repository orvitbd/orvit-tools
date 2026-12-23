<?php
// OrViT tOoLs Admin — GitHub token/config charai chole.
// admin.php, data.php ar storage.json ek-i folder e (PHP hosting) rakhlei hobe.
// Login password er bcrypt hash niche ache (plain password code e nai).
declare(strict_types=1);

const ADMIN_PASS_HASH = '$2y$12$tu3qqlikUO21OmC8AM3OGeu4TsxMRBsEeu/7PMhI2mRKg.Is/uq4m';
const DATA_FILE = __DIR__ . '/storage.json';
const UPLOAD_DIR = __DIR__ . '/assets/uploads';
const MAX_UPLOAD = 5242880; // 5 MB

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_ok(): bool {
    return isset($_POST['csrf']) && hash_equals(csrf_token(), (string)$_POST['csrf']);
}
function default_data(): array {
    return [
        'channel' => ['name' => 'OrViT tOoLs', 'tagline' => '', 'eyebrow' => '',
                      'headline' => '', 'lead' => '', 'youtubeUrl' => '', 'banner' => ''],
        'seo' => ['title' => '', 'description' => '', 'keywords' => '', 'ogImage' => ''],
        'tools' => [],
    ];
}
function load_data(): array {
    if (!is_file(DATA_FILE)) return default_data();
    $data = json_decode((string)file_get_contents(DATA_FILE), true);
    if (!is_array($data)) return default_data();
    $data += default_data();
    if (!is_array($data['channel'])) $data['channel'] = [];
    if (!is_array($data['seo'])) $data['seo'] = [];
    if (!is_array($data['tools'])) $data['tools'] = [];
    return $data;
}
function save_data(array $data): bool {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) return false;
    if (is_file(DATA_FILE)) @copy(DATA_FILE, DATA_FILE . '.bak');
    $tmp = DATA_FILE . '.tmp-' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) return false;
    if (!rename($tmp, DATA_FILE)) { @unlink($tmp); return false; }
    return true;
}
function slugify(string $s): string {
    $s = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($s)));
    return trim((string)$s, '-');
}
function site_base_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'orvit.gt.tc';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}
function handle_upload(array $file, string $slug, ?string &$error): ?string {
    $error = null;
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'Image upload hoyni (error ' . $file['error'] . ')'; return null; }
    if (($file['size'] ?? 0) > MAX_UPLOAD) { $error = 'Image 5MB er beshi hote parbe na'; return null; }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : '';
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $error = 'Shudhu JPG, PNG, GIF ba WebP image deya jabe'; return null;
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true)) {
        $error = 'assets/uploads folder banano jayni, hosting permission check koro'; return null;
    }
    $name = ($slug !== '' ? $slug : 'tool') . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        $error = 'Image save kora jayni, folder permission check koro'; return null;
    }
    return site_base_url() . '/assets/uploads/' . $name;
}

$flash = null; $flashType = 'ok';
$loggedIn = !empty($_SESSION['admin_logged_in']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'login') {
        $lockedUntil = (int)($_SESSION['locked_until'] ?? 0);
        if (time() < $lockedUntil) {
            $flash = 'Onek bar vul password diyecho. ' . ceil(($lockedUntil - time()) / 60) . ' minute pore abar try koro.';
            $flashType = 'err';
        } elseif (!csrf_ok()) {
            $flash = 'Session expire hoye geche, page refresh kore abar login koro.'; $flashType = 'err';
        } elseif (password_verify((string)($_POST['password'] ?? ''), ADMIN_PASS_HASH)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['attempts'] = 0;
            unset($_SESSION['locked_until'], $_SESSION['csrf']);
            $loggedIn = true;
            $flash = 'Login hoyeche. Ekhon tool edit kore Save chap dao.';
        } else {
            $_SESSION['attempts'] = (int)($_SESSION['attempts'] ?? 0) + 1;
            if ($_SESSION['attempts'] >= 5) {
                $_SESSION['locked_until'] = time() + 300;
                $_SESSION['attempts'] = 0;
                $flash = '5 bar vul password. 5 minute lock thakbe.';
            } else {
                $flash = 'Password vul hoyeche. Abar try koro.';
            }
            $flashType = 'err';
        }
    } elseif ($action === 'logout' && $loggedIn) {
        if (csrf_ok()) {
            $_SESSION = [];
            session_destroy();
            header('Location: admin.php');
            exit;
        }
    } elseif ($action === 'save' && $loggedIn) {
        if (!csrf_ok()) {
            $flash = 'Session expire hoye geche, page refresh kore abar save koro.'; $flashType = 'err';
        } else {
            $chIn = is_array($_POST['channel'] ?? null) ? $_POST['channel'] : [];
            $seoIn = is_array($_POST['seo'] ?? null) ? $_POST['seo'] : [];
            $toolsIn = is_array($_POST['tools'] ?? null) ? $_POST['tools'] : [];
            $data = default_data();
            foreach (['name', 'tagline', 'eyebrow', 'headline', 'lead', 'youtubeUrl', 'banner'] as $k) {
                $data['channel'][$k] = trim((string)($chIn[$k] ?? ''));
            }
            foreach (['title', 'description', 'keywords', 'ogImage'] as $k) {
                $data['seo'][$k] = trim((string)($seoIn[$k] ?? ''));
            }
            $errors = []; $seenSlugs = [];
            foreach ($toolsIn as $i => $t) {
                if (!is_array($t)) continue;
                $title = trim((string)($t['title'] ?? ''));
                if ($title === '') continue;
                $slug = slugify((string)($t['slug'] ?? ''));
                if ($slug === '') $slug = slugify($title);
                if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
                    $errors[] = '"' . $title . '" er slug thik nai (shudhu choto english letter, number ar hyphen).';
                    continue;
                }
                if (isset($seenSlugs[$slug])) {
                    $errors[] = 'Slug "' . $slug . '" duibar ache, prottek tool er slug alada hote hobe.';
                    continue;
                }
                $seenSlugs[$slug] = true;
                $image = trim((string)($t['image'] ?? ''));
                $tmpName = $_FILES['tools']['tmp_name'][$i]['image_file'] ?? '';
                if ($tmpName !== '') {
                    $fileArr = [
                        'name' => $_FILES['tools']['name'][$i]['image_file'] ?? '',
                        'type' => $_FILES['tools']['type'][$i]['image_file'] ?? '',
                        'tmp_name' => $tmpName,
                        'error' => $_FILES['tools']['error'][$i]['image_file'] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $_FILES['tools']['size'][$i]['image_file'] ?? 0,
                    ];
                    $upErr = null;
                    $url = handle_upload($fileArr, $slug, $upErr);
                    if ($upErr !== null) $errors[] = '"' . $title . '": ' . $upErr;
                    elseif ($url !== null) $image = $url;
                }
                $links = [];
                foreach ((array)($t['links'] ?? []) as $l) {
                    if (!is_array($l)) continue;
                    $url = trim((string)($l['url'] ?? ''));
                    if ($url === '') continue;
                    $links[] = ['label' => trim((string)($l['label'] ?? '')) ?: 'Open Link', 'url' => $url];
                }
                $promos = [];
                foreach ((array)($t['promoCodes'] ?? []) as $p) {
                    if (!is_array($p)) continue;
                    $code = trim((string)($p['code'] ?? ''));
                    if ($code === '') continue;
                    $promos[] = ['code' => $code];
                }
                $data['tools'][] = [
                    'id' => $slug, 'slug' => $slug, 'title' => $title,
                    'description' => trim((string)($t['description'] ?? '')),
                    'image' => $image,
                    'videoUrl' => trim((string)($t['videoUrl'] ?? '')),
                    'links' => $links, 'promoCodes' => $promos,
                ];
            }
            if ($errors) {
                $flash = implode(' ', $errors) . ' Kichui save hoyni, thik kore abar Save dao.';
                $flashType = 'err';
            } elseif (save_data($data)) {
                $flash = 'Save hoyeche! Website e ekhon notun data dekhabe (data.php diye live).';
            } else {
                $flash = 'storage.json e lekha jayni. Hosting e file/folder permission (writable) check koro.';
                $flashType = 'err';
            }
            $formData = $data;
        }
    }
}

if (!isset($formData)) $formData = load_data();
$channel = $formData['channel'] + default_data()['channel'];
$seo = $formData['seo'] + default_data()['seo'];
$tools = array_values((array)$formData['tools']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>OrViT tOoLs Admin</title>
<style>
:root{color-scheme:light;--bg:#f4f4f4;--card:#fff;--text:#0a0a0a;--muted:#5a5a5a;--border:#d9d9d9}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans Bengali",sans-serif;background:var(--bg);color:var(--text);line-height:1.5}
.wrap{width:min(860px,100% - 24px);margin:0 auto;padding:20px 0 110px}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
.brand{font-weight:850;font-size:1.25rem;letter-spacing:-.01em}
.brand small{display:block;font-weight:600;font-size:.8rem;color:var(--muted)}
.card{background:var(--card);border:1px solid var(--border);border-radius:18px;padding:20px;margin-bottom:16px;box-shadow:0 10px 28px -18px rgba(0,0,0,.35)}
.card h2{margin:0 0 14px;font-size:1.05rem}
label{display:block;font-weight:700;font-size:.88rem;margin:12px 0 5px}
input[type=text],input[type=url],input[type=password],textarea{width:100%;padding:11px 13px;border:1px solid var(--border);border-radius:12px;font:inherit;background:#fff;color:var(--text)}
input:focus,textarea:focus{outline:3px solid rgba(0,0,0,.25);border-color:#000}
textarea{min-height:76px;resize:vertical}
.hint{font-size:.82rem;color:var(--muted);margin-top:4px}
.flash{padding:13px 16px;border-radius:14px;margin-bottom:16px;font-weight:700;border:1px solid #000;background:#fff}
.flash.err{background:#111;color:#fff}
.btn{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:999px;border:1px solid #000;background:#fff;color:#000;font:inherit;font-weight:750;cursor:pointer;text-decoration:none}
.btn:active{transform:scale(.97)}
.btn.black{background:#000;color:#fff}
.btn.small{padding:7px 13px;font-size:.88rem}
.btn.ghost{border-color:var(--border);color:var(--muted)}
.tool-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.tool-head h2{margin:0}
.tool-actions{display:flex;gap:6px;flex-wrap:wrap}
.row{display:flex;gap:8px;margin-top:8px}
.row input{flex:1;min-width:0}
.row .btn{flex:none}
.share-preview{font-size:.85rem;color:var(--muted);word-break:break-all;margin-top:5px}
.thumb{max-width:220px;width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:12px;border:1px solid var(--border);filter:grayscale(1);display:block;margin-top:8px}
.sticky-bar{position:fixed;left:0;right:0;bottom:0;background:rgba(255,255,255,.92);backdrop-filter:blur(12px);border-top:1px solid var(--border);padding:12px 0 calc(12px + env(safe-area-inset-bottom));z-index:20}
.sticky-bar .wrap{padding:0;display:flex;gap:10px;align-items:center;justify-content:space-between}
.login-box{max-width:400px;margin:12vh auto 0}
@media(max-width:640px){.card{padding:16px}.row{flex-wrap:wrap}}
</style>
</head>
<body>
<div class="wrap">
<?php if (!$loggedIn): ?>
  <div class="card login-box">
    <div class="brand">OrViT tOoLs<small>Admin login</small></div>
    <?php if ($flash): ?><p class="flash <?= h($flashType) ?>" style="margin-top:16px"><?= h($flash) ?></p><?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="action" value="login">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autofocus>
      <p style="margin:18px 0 0"><button class="btn black" type="submit" style="width:100%;justify-content:center">Login koro</button></p>
    </form>
  </div>
<?php else: ?>
  <div class="topbar">
    <div class="brand">OrViT tOoLs Admin<small>Token lagbe na — save korlei storage.json update hobe</small></div>
    <form method="post" style="margin:0">
      <input type="hidden" name="action" value="logout">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <button class="btn small ghost" type="submit">Logout</button>
    </form>
  </div>
  <?php if ($flash): ?><p class="flash <?= h($flashType) ?>"><?= h($flash) ?></p><?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="adminForm">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <section class="card">
      <h2>Channel</h2>
      <label>Channel naam</label>
      <input type="text" name="channel[name]" value="<?= h($channel['name']) ?>">
      <label>Eyebrow (choto pill lekha)</label>
      <input type="text" name="channel[eyebrow]" value="<?= h($channel['eyebrow']) ?>">
      <label>Headline (boro title)</label>
      <input type="text" name="channel[headline]" value="<?= h($channel['headline']) ?>">
      <label>Lead (headline er niche lekha)</label>
      <textarea name="channel[lead]"><?= h($channel['lead']) ?></textarea>
      <label>Tagline</label>
      <input type="text" name="channel[tagline]" value="<?= h($channel['tagline']) ?>">
      <label>YouTube channel link</label>
      <input type="url" name="channel[youtubeUrl]" value="<?= h($channel['youtubeUrl']) ?>" placeholder="https://youtube.com/@...">
      <label>Banner image link</label>
      <input type="text" name="channel[banner]" value="<?= h($channel['banner']) ?>" placeholder="assets/banner.webp ba https://...">
    </section>
    <section class="card">
      <h2>SEO</h2>
      <label>SEO title</label>
      <input type="text" name="seo[title]" value="<?= h($seo['title']) ?>">
      <label>SEO description</label>
      <textarea name="seo[description]"><?= h($seo['description']) ?></textarea>
      <label>Keywords</label>
      <input type="text" name="seo[keywords]" value="<?= h($seo['keywords']) ?>">
      <label>OG image link (share preview)</label>
      <input type="text" name="seo[ogImage]" value="<?= h($seo['ogImage']) ?>">
    </section>
    <div id="toolsList">
    <?php foreach ($tools as $i => $t): $t = (array)$t; ?>
      <section class="card tool-card">
        <div class="tool-head">
          <h2 class="tool-num">Tool <?= $i + 1 ?></h2>
          <div class="tool-actions">
            <button type="button" class="btn small ghost" data-act="up">↑ Upor</button>
            <button type="button" class="btn small ghost" data-act="down">↓ Nich</button>
            <button type="button" class="btn small ghost" data-act="dup">Duplicate</button>
            <button type="button" class="btn small ghost" data-act="del">Delete</button>
          </div>
        </div>
        <label>Tool title *</label>
        <input type="text" data-field="title" name="tools[<?= $i ?>][title]" value="<?= h($t['title'] ?? '') ?>">
        <label>Custom slug (share link er naam)</label>
        <input type="text" data-field="slug" name="tools[<?= $i ?>][slug]" value="<?= h($t['slug'] ?? '') ?>" placeholder="jemon: guild-glory-file">
        <div class="share-preview">Share link: <span data-share-preview>/tool/<?= h($t['slug'] ?? '') ?></span></div>
        <label>Image link</label>
        <input type="text" data-field="image" name="tools[<?= $i ?>][image]" value="<?= h($t['image'] ?? '') ?>" placeholder="https://... ba assets/...">
        <?php if (!empty($t['image'])): ?><img class="thumb" src="<?= h($t['image']) ?>" alt=""><?php endif; ?>
        <label>Ba notun image upload koro (JPG/PNG/GIF/WebP, max 5MB)</label>
        <input type="file" data-field="image_file" name="tools[<?= $i ?>][image_file]" accept=".jpg,.jpeg,.png,.gif,.webp,image/*">
        <label>Description</label>
        <textarea name="tools[<?= $i ?>][description]"><?= h($t['description'] ?? '') ?></textarea>
        <label>Tutorial video link</label>
        <input type="url" name="tools[<?= $i ?>][videoUrl]" value="<?= h($t['videoUrl'] ?? '') ?>" placeholder="https://youtube.com/watch?v=...">
        <label>Website links</label>
        <div data-links>
        <?php foreach ((array)($t['links'] ?? []) as $j => $l): $l = (array)$l; ?>
          <div class="row" data-link-row>
            <input type="text" name="tools[<?= $i ?>][links][<?= $j ?>][label]" value="<?= h($l['label'] ?? '') ?>" placeholder="Button lekha">
            <input type="url" name="tools[<?= $i ?>][links][<?= $j ?>][url]" value="<?= h($l['url'] ?? '') ?>" placeholder="https://...">
            <button type="button" class="btn small ghost" data-act="del-row">✕</button>
          </div>
        <?php endforeach; ?>
        </div>
        <p><button type="button" class="btn small" data-act="add-link">+ Link add koro</button></p>
        <label>Promo codes</label>
        <div data-promos>
        <?php foreach ((array)($t['promoCodes'] ?? []) as $j => $p): $p = (array)$p; ?>
          <div class="row" data-promo-row>
            <input type="text" name="tools[<?= $i ?>][promoCodes][<?= $j ?>][code]" value="<?= h($p['code'] ?? '') ?>" placeholder="Promo code">
            <button type="button" class="btn small ghost" data-act="del-row">✕</button>
          </div>
        <?php endforeach; ?>
        </div>
        <p><button type="button" class="btn small" data-act="add-promo">+ Promo code add koro</button></p>
      </section>
    <?php endforeach; ?>
    </div>
    <p><button type="button" class="btn" id="addTool">+ Notun tool add koro</button></p>
    <div class="sticky-bar">
      <div class="wrap">
        <span class="hint">Save korle storage.json update hobe</span>
        <button class="btn black" type="submit">Save koro</button>
      </div>
    </div>
  </form>
  <template id="toolTemplate">
    <section class="card tool-card">
      <div class="tool-head">
        <h2 class="tool-num">Tool</h2>
        <div class="tool-actions">
          <button type="button" class="btn small ghost" data-act="up">↑ Upor</button>
          <button type="button" class="btn small ghost" data-act="down">↓ Nich</button>
          <button type="button" class="btn small ghost" data-act="dup">Duplicate</button>
          <button type="button" class="btn small ghost" data-act="del">Delete</button>
        </div>
      </div>
      <label>Tool title *</label>
      <input type="text" data-field="title" name="tools[0][title]" value="">
      <label>Custom slug (share link er naam)</label>
      <input type="text" data-field="slug" name="tools[0][slug]" value="" placeholder="jemon: guild-glory-file">
      <div class="share-preview">Share link: <span data-share-preview>/tool/</span></div>
      <label>Image link</label>
      <input type="text" data-field="image" name="tools[0][image]" value="" placeholder="https://... ba assets/...">
      <label>Ba notun image upload koro (JPG/PNG/GIF/WebP, max 5MB)</label>
      <input type="file" data-field="image_file" name="tools[0][image_file]" accept=".jpg,.jpeg,.png,.gif,.webp,image/*">
      <label>Description</label>
      <textarea name="tools[0][description]"></textarea>
      <label>Tutorial video link</label>
      <input type="url" name="tools[0][videoUrl]" value="" placeholder="https://youtube.com/watch?v=...">
      <label>Website links</label>
      <div data-links></div>
      <p><button type="button" class="btn small" data-act="add-link">+ Link add koro</button></p>
      <label>Promo codes</label>
      <div data-promos></div>
      <p><button type="button" class="btn small" data-act="add-promo">+ Promo code add koro</button></p>
    </section>
  </template>
<?php endif; ?>
</div>
<?php if ($loggedIn): ?>
<script>
(function(){
  var list=document.getElementById('toolsList');
  function slugify(s){return s.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');}
  function renumber(){
    list.querySelectorAll('.tool-card').forEach(function(card,i){
      card.querySelector('.tool-num').textContent='Tool '+(i+1);
      card.querySelectorAll('[name]').forEach(function(el){
        el.name=el.name.replace(/^tools\[\d+\]/,'tools['+i+']');
      });
      card.querySelectorAll('[data-link-row]').forEach(function(row,j){
        row.querySelectorAll('[name]').forEach(function(el){
          el.name=el.name.replace(/\[links\]\[\d+\]/,'[links]['+j+']');
        });
      });
      card.querySelectorAll('[data-promo-row]').forEach(function(row,j){
        row.querySelectorAll('[name]').forEach(function(el){
          el.name=el.name.replace(/\[promoCodes\]\[\d+\]/,'[promoCodes]['+j+']');
        });
      });
    });
  }
  function bindCard(card){
    var title=card.querySelector('[data-field="title"]');
    var slug=card.querySelector('[data-field="slug"]');
    var preview=card.querySelector('[data-share-preview]');
    function upd(){preview.textContent='/tool/'+(slugify(slug.value)||slugify(title.value));}
    title.addEventListener('input',function(){if(!slug.dataset.touched)slug.value=slugify(title.value);upd();});
    slug.addEventListener('input',function(){slug.dataset.touched='1';upd();});
    upd();
  }
  list.querySelectorAll('.tool-card').forEach(bindCard);
  document.getElementById('addTool').addEventListener('click',function(){
    var card=document.getElementById('toolTemplate').content.firstElementChild.cloneNode(true);
    list.appendChild(card);bindCard(card);renumber();
    card.scrollIntoView({behavior:'smooth',block:'start'});
    card.querySelector('[data-field="title"]').focus();
  });
  list.addEventListener('click',function(e){
    var btn=e.target.closest('[data-act]');if(!btn)return;
    var card=btn.closest('.tool-card');var act=btn.dataset.act;
    if(act==='del'){if(confirm('Ei tool ta delete korbe? Save na kora porjonto final hobe na.'))card.remove();}
    else if(act==='dup'){
      var copy=card.cloneNode(true);
      copy.querySelectorAll('input[type=file]').forEach(function(f){f.value='';});
      var s=copy.querySelector('[data-field="slug"]');if(s.value)s.value=s.value+'-copy';
      card.after(copy);bindCard(copy);
    }
    else if(act==='up'&&card.previousElementSibling)list.insertBefore(card,card.previousElementSibling);
    else if(act==='down'&&card.nextElementSibling)list.insertBefore(card.nextElementSibling,card);
    else if(act==='del-row')btn.closest('.row').remove();
    else if(act==='add-link'){
      var d=document.createElement('div');d.className='row';d.setAttribute('data-link-row','');
      d.innerHTML='<input type="text" name="tools[0][links][0][label]" placeholder="Button lekha">'+
        '<input type="url" name="tools[0][links][0][url]" placeholder="https://...">'+
        '<button type="button" class="btn small ghost" data-act="del-row">✕</button>';
      card.querySelector('[data-links]').appendChild(d);
    }
    else if(act==='add-promo'){
      var p=document.createElement('div');p.className='row';p.setAttribute('data-promo-row','');
      p.innerHTML='<input type="text" name="tools[0][promoCodes][0][code]" placeholder="Promo code">'+
        '<button type="button" class="btn small ghost" data-act="del-row">✕</button>';
      card.querySelector('[data-promos]').appendChild(p);
    }
    renumber();
  });
  document.getElementById('adminForm').addEventListener('submit',renumber);
  renumber();
})();
</script>
<?php endif; ?>
</body>
</html>
