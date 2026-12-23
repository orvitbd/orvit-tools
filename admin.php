<?php
/**
 * OrViT tOoLs — Admin Panel (standalone PHP)
 *
 * Ei file ta Vercel e cholbe na (Vercel native PHP run kore na).
 * Eta alada PHP hosting e upload koro, sathe config.php.
 * Admin ekhan theke GitHub API diye orvit-tools repo er storage.json
 * update/commit kore, ar Vercel GitHub theke auto redeploy hoye
 * public website update hoye jay.
 *
 * Security:
 * - Session login, password_hash diye verify (config.php te hash)
 * - CSRF token prottek form e
 * - GitHub token shudhu server-side config.php te, public code/JSON e na
 */

declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();

function h($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/* ---------------- Config ---------------- */
$configFile = __DIR__ . '/config.php';
$config = file_exists($configFile) ? require $configFile : null;
$configOk = is_array($config)
    && !empty($config['admin_password_hash'])
    && $config['admin_password_hash'] !== 'PASTE_PASSWORD_HASH_HERE'
    && !empty($config['github_token'])
    && $config['github_token'] !== 'PASTE_GITHUB_TOKEN_HERE';

/* ---------------- CSRF ---------------- */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}
function csrf_ok(): bool
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

/* ---------------- GitHub API ---------------- */
function github_api(array $config, string $method, string $path, ?array $body = null): array
{
    $url = 'https://api.github.com' . $path;
    $ch = curl_init($url);
    $headers = [
        'Authorization: Bearer ' . $config['github_token'],
        'Accept: application/vnd.github+json',
        'X-GitHub-Api-Version: 2022-11-28',
        'User-Agent: OrViT-Tools-Admin',
    ];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($headers, ['Content-Type: application/json']));
    }
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['status' => 0, 'data' => null, 'error' => 'GitHub e connect kora jayni: ' . $err];
    }
    $data = json_decode($raw, true);
    return ['status' => $status, 'data' => $data, 'error' => null];
}

function repo_path(array $config, string $file): string
{
    return '/repos/' . rawurlencode($config['github_owner']) . '/' .
        rawurlencode($config['github_repo']) . '/contents/' .
        implode('/', array_map('rawurlencode', explode('/', $file)));
}

/** storage.json GitHub theke poro. Return: [data|null, sha|null, error|null] */
function get_storage(array $config): array
{
    $path = repo_path($config, $config['storage_path'] ?? 'storage.json')
        . '?ref=' . rawurlencode($config['github_branch'] ?? 'main');
    $res = github_api($config, 'GET', $path);
    if ($res['error']) {
        return [null, null, $res['error']];
    }
    if ($res['status'] === 404) {
        // File ekhono nai — khali structure diye shuru, publish korle toiri hobe
        return [['channel' => [], 'seo' => [], 'tools' => []], null, null];
    }
    if ($res['status'] !== 200 || empty($res['data']['content'])) {
        $msg = $res['data']['message'] ?? ('HTTP ' . $res['status']);
        return [null, null, 'GitHub theke storage.json pora jayni: ' . $msg];
    }
    $json = base64_decode(str_replace("\n", '', $res['data']['content']), true);
    $data = json_decode((string)$json, true);
    if (!is_array($data)) {
        return [null, null, 'storage.json er JSON thik nai. GitHub e file ta check koro.'];
    }
    return [$data, $res['data']['sha'] ?? null, null];
}

/** Ekta file GitHub e commit koro. Return error string ba null. */
function put_file(array $config, string $file, string $content, string $message, ?string $sha = null): ?string
{
    $body = [
        'message' => $message,
        'content' => base64_encode($content),
        'branch'  => $config['github_branch'] ?? 'main',
    ];
    if ($sha) {
        $body['sha'] = $sha;
    }
    $res = github_api($config, 'PUT', repo_path($config, $file), $body);
    if ($res['error']) {
        return $res['error'];
    }
    if ($res['status'] !== 200 && $res['status'] !== 201) {
        $msg = $res['data']['message'] ?? ('HTTP ' . $res['status']);
        return 'GitHub publish hoyni: ' . $msg;
    }
    return null;
}

function slugify(string $text): string
{
    $s = strtolower(trim($text));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string)$s, '-');
}

/* ---------------- Actions ---------------- */
$errors = [];
$success = null;
$uploadedImagePath = null;
$loggedIn = !empty($_SESSION['admin_logged_in']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $configOk) {
    if (!csrf_ok()) {
        $errors[] = 'CSRF check fail koreche. Page refresh kore abar try koro.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'login') {
            $lockUntil = $_SESSION['login_lock_until'] ?? 0;
            if (time() < $lockUntil) {
                $errors[] = 'Onek bar bhul password diyecho. Ektu pore abar try koro.';
            } elseif (password_verify((string)($_POST['password'] ?? ''), $config['admin_password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $_SESSION['login_attempts'] = 0;
                $loggedIn = true;
            } else {
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_lock_until'] = time() + 300;
                    $_SESSION['login_attempts'] = 0;
                }
                $errors[] = 'Password bhul.';
            }
        }

        if ($action === 'logout' && $loggedIn) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
            exit;
        }

        if ($action === 'upload_image' && $loggedIn) {
            if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Image upload hoyni. File select korecho to?';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Image 5 MB er beshi hote parbe na.';
            } else {
                $info = @getimagesize($_FILES['image']['tmp_name']);
                $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
                if (!$info || !isset($allowed[$info[2]])) {
                    $errors[] = 'Shudhu JPG, PNG, GIF ba WebP image upload kora jabe.';
                } else {
                    $base = slugify(pathinfo($_FILES['image']['name'], PATHINFO_FILENAME)) ?: 'image';
                    $file = 'assets/uploads/' . date('YmdHis') . '-' . $base . '.' . $allowed[$info[2]];
                    $content = file_get_contents($_FILES['image']['tmp_name']);
                    $err = put_file($config, $file, (string)$content, 'Admin: image upload ' . basename($file));
                    if ($err) {
                        $errors[] = $err;
                    } else {
                        $uploadedImagePath = '/' . $file;
                        $success = 'Image GitHub e upload hoyeche. Nicher path ta tool er Image URL ghore bosiye Publish koro.';
                    }
                }
            }
        }

        if ($action === 'save' && $loggedIn) {
            $channel = [
                'name'       => trim((string)($_POST['channel']['name'] ?? '')),
                'banner'     => trim((string)($_POST['channel']['banner'] ?? '')),
                'youtubeUrl' => trim((string)($_POST['channel']['youtubeUrl'] ?? '')),
            ];
            $seo = [
                'title'       => trim((string)($_POST['seo']['title'] ?? '')),
                'description' => trim((string)($_POST['seo']['description'] ?? '')),
                'keywords'    => trim((string)($_POST['seo']['keywords'] ?? '')),
                'ogImage'     => trim((string)($_POST['seo']['ogImage'] ?? '')),
            ];

            $tools = [];
            $seenSlugs = [];
            foreach ((array)($_POST['tools'] ?? []) as $i => $t) {
                $title = trim((string)($t['title'] ?? ''));
                $slug = trim((string)($t['slug'] ?? ''));
                if ($slug === '' && $title !== '') {
                    $slug = slugify($title);
                }
                if ($title === '') {
                    $errors[] = 'Tool #' . ($i + 1) . ': title dite hobe.';
                    continue;
                }
                if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                    $errors[] = '"' . $title . '": slug shudhu chhoto hater English letter, number ar hyphen (-) hote parbe. Example: guild-glory-file';
                    continue;
                }
                if (isset($seenSlugs[$slug])) {
                    $errors[] = '"' . $title . '": slug "' . $slug . '" agei arekta tool use korche. Prottek tool er slug alada hote hobe.';
                    continue;
                }
                $seenSlugs[$slug] = true;

                $links = [];
                foreach ((array)($t['links'] ?? []) as $l) {
                    $label = trim((string)($l['label'] ?? ''));
                    $url = trim((string)($l['url'] ?? ''));
                    if ($url === '') {
                        continue;
                    }
                    if (!preg_match('#^https?://#i', $url)) {
                        $errors[] = '"' . $title . '": link obosshoi http:// ba https:// diye shuru hote hobe — ' . $url;
                        continue;
                    }
                    $links[] = ['label' => $label !== '' ? $label : 'Open Link', 'url' => $url];
                }

                $promos = [];
                foreach ((array)($t['promoCodes'] ?? []) as $p) {
                    $code = trim((string)($p['code'] ?? ''));
                    if ($code !== '') {
                        $promos[] = ['code' => $code];
                    }
                }

                $videoUrl = trim((string)($t['videoUrl'] ?? ''));
                if ($videoUrl !== '' && !preg_match('#^https?://#i', $videoUrl)) {
                    $errors[] = '"' . $title . '": tutorial link https:// diye shuru hote hobe.';
                }

                $tools[] = [
                    'id'          => $slug,
                    'title'       => $title,
                    'slug'        => $slug,
                    'image'       => trim((string)($t['image'] ?? '')),
                    'description' => trim((string)($t['description'] ?? '')),
                    'links'       => $links,
                    'promoCodes'  => $promos,
                    'videoUrl'    => $videoUrl,
                ];
            }

            if (!$errors) {
                $data = ['channel' => $channel, 'seo' => $seo, 'tools' => $tools];
                $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
                // Publish er age latest sha nao, jate onno jayga theke change hole conflict dhora pore
                [, $sha, $loadErr] = get_storage($config);
                if ($loadErr) {
                    $errors[] = $loadErr;
                } else {
                    $err = put_file($config, $config['storage_path'] ?? 'storage.json', $json, 'Admin: storage.json update', $sha);
                    if ($err) {
                        $errors[] = $err;
                    } else {
                        $success = 'Publish hoyeche! GitHub e storage.json commit hoyeche, Vercel ekhon auto redeploy korbe. 1-2 minute pore website e change dekhte paba.';
                    }
                }
            }

            // Error thakle user er lekha data-i abar dekhai, jate hariye na jay
            if ($errors) {
                $formData = [
                    'channel' => $channel,
                    'seo'     => $seo,
                    'tools'   => array_values((array)($_POST['tools'] ?? [])),
                ];
            }
        }
    }
}

/* ---------------- Form data load ---------------- */
$formData = $formData ?? null;
if ($configOk && $loggedIn && $formData === null) {
    [$loaded, , $loadErr] = get_storage($config);
    if ($loadErr) {
        $errors[] = $loadErr;
        $formData = ['channel' => [], 'seo' => [], 'tools' => []];
    } else {
        $formData = $loaded;
    }
}
$siteUrl = rtrim((string)($config['site_url'] ?? ''), '/');

/* ---------------- Render helpers ---------------- */
function tool_box(array $t, int $i, string $siteUrl): void
{
    $slug = (string)($t['slug'] ?? '');
    ?>
    <fieldset class="tool-box">
      <legend><?= h($t['title'] ?? 'Notun Tool') ?></legend>
      <div class="tool-actions">
        <button type="button" data-act="up">↑ Upre</button>
        <button type="button" data-act="down">↓ Niche</button>
        <button type="button" data-act="dup">Duplicate</button>
        <button type="button" data-act="del" class="danger">Delete</button>
      </div>
      <label>Tool er naam *
        <input type="text" name="tools[<?= $i ?>][title]" value="<?= h($t['title'] ?? '') ?>" required>
      </label>
      <label>Custom slug * <span class="hint">share link hobe: <?= h($siteUrl) ?>/tool/<b class="slug-preview"><?= h($slug) ?></b></span>
        <input type="text" name="tools[<?= $i ?>][slug]" value="<?= h($slug) ?>" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="guild-glory-file">
      </label>
      <label>Image URL <span class="hint">ba niche Image Upload theke path bosao</span>
        <input type="text" name="tools[<?= $i ?>][image]" value="<?= h($t['image'] ?? '') ?>" placeholder="assets/placeholder.svg">
      </label>
      <?php if (!empty($t['image'])): ?>
        <img class="thumb" src="<?= h(str_starts_with((string)$t['image'], 'http') || str_starts_with((string)$t['image'], '/') ? $t['image'] : $siteUrl . '/' . $t['image']) ?>" alt="">
      <?php endif; ?>
      <label>Description
        <textarea name="tools[<?= $i ?>][description]" rows="3"><?= h($t['description'] ?? '') ?></textarea>
      </label>

      <div class="sub-title">Website Links</div>
      <div class="rows" data-rows="links">
        <?php foreach (array_values((array)($t['links'] ?? [])) as $j => $l): ?>
          <div class="row">
            <input type="text" name="tools[<?= $i ?>][links][<?= $j ?>][label]" value="<?= h($l['label'] ?? '') ?>" placeholder="Label (Download)">
            <input type="url" name="tools[<?= $i ?>][links][<?= $j ?>][url]" value="<?= h($l['url'] ?? '') ?>" placeholder="https://...">
            <button type="button" data-act="del-row" class="danger">✕</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" data-act="add-link">+ Link add koro</button>

      <div class="sub-title">Promo Codes</div>
      <div class="rows" data-rows="promoCodes">
        <?php foreach (array_values((array)($t['promoCodes'] ?? [])) as $j => $p): ?>
          <div class="row">
            <input type="text" name="tools[<?= $i ?>][promoCodes][<?= $j ?>][code]" value="<?= h($p['code'] ?? '') ?>" placeholder="PROMO2026">
            <button type="button" data-act="del-row" class="danger">✕</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" data-act="add-promo">+ Promo code add koro</button>

      <label>Tutorial video link
        <input type="url" name="tools[<?= $i ?>][videoUrl]" value="<?= h($t['videoUrl'] ?? '') ?>" placeholder="https://youtube.com/watch?v=...">
      </label>
    </fieldset>
    <?php
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Panel — OrViT tOoLs</title>
<style>
  :root{--bg:#f4f7f4;--surface:#fff;--text:#10231a;--muted:#5b6f63;--border:#dce8dc;--accent:#16a34a;--danger:#dc2626}
  *{box-sizing:border-box}
  body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--text);line-height:1.5}
  .wrap{width:min(860px,100% - 28px);margin-inline:auto;padding:22px 0 110px}
  h1{font-size:1.5rem;margin:0 0 4px}
  .muted{color:var(--muted)}
  .card{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:18px;margin:16px 0}
  label{display:block;font-weight:600;margin:14px 0 6px}
  .hint{font-weight:400;color:var(--muted);font-size:.86rem}
  input[type=text],input[type=url],input[type=password],textarea{width:100%;padding:12px 14px;border:1px solid var(--border);border-radius:12px;font-size:1rem;background:#fff;color:var(--text)}
  button{border:1px solid var(--border);background:#eef4ee;color:var(--text);border-radius:999px;padding:9px 16px;font-size:.95rem;font-weight:600;cursor:pointer;min-height:42px}
  button.primary{background:linear-gradient(120deg,#16a34a,#84cc16);color:#fff;border:none}
  button.danger{color:var(--danger)}
  fieldset.tool-box{border:1px solid var(--border);border-radius:16px;background:var(--surface);padding:6px 18px 18px;margin:16px 0}
  legend{font-weight:800;padding:0 8px}
  .tool-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
  .sub-title{font-weight:700;margin:18px 0 8px}
  .row{display:flex;gap:8px;margin-bottom:8px}
  .row input{flex:1;min-width:0}
  .thumb{width:180px;max-width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:12px;margin-top:8px;border:1px solid var(--border)}
  .alert{border-radius:14px;padding:14px 16px;margin:14px 0}
  .alert.error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
  .alert.success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
  .alert ul{margin:0;padding-left:18px}
  .publish-bar{position:fixed;left:0;right:0;bottom:0;background:rgba(255,255,255,.94);border-top:1px solid var(--border);padding:12px 14px;display:flex;gap:10px;justify-content:center;backdrop-filter:blur(8px)}
  .publish-bar button{flex:1;max-width:420px;padding:14px;font-size:1.02rem}
  code{background:#eef4ee;padding:2px 7px;border-radius:7px;word-break:break-all}
  .top-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
</style>
</head>
<body>
<div class="wrap">
  <h1>Admin Panel</h1>
  <p class="muted">OrViT tOoLs — ekhan theke publish korle GitHub er <code>storage.json</code> update hobe, Vercel auto redeploy korbe.</p>

  <?php if ($errors): ?>
    <div class="alert error"><ul>
      <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="alert success"><?= h($success) ?>
      <?php if ($uploadedImagePath): ?><br><code><?= h($uploadedImagePath) ?></code><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!$configOk): ?>
    <div class="card">
      <h2>Age setup shesh koro</h2>
      <p><code>config.example.php</code> copy kore <code>config.php</code> banao, tarpor:</p>
      <ol>
        <li>Password hash banao: <code>php -r "echo password_hash('tomar-strong-password', PASSWORD_DEFAULT), PHP_EOL;"</code></li>
        <li>GitHub fine-grained token banao — shudhu <b>orvit-tools</b> repo, permission <b>Contents: Read and write</b>.</li>
        <li>Hash ar token <code>config.php</code> te bosao. Ei file kokhono GitHub e upload koro na.</li>
      </ol>
    </div>

  <?php elseif (!$loggedIn): ?>
    <form class="card" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="login">
      <label>Admin password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <p><button class="primary" type="submit" style="width:100%;padding:14px">Login</button></p>
    </form>

  <?php else: ?>
    <div class="top-row">
      <span class="muted">Website: <a href="<?= h($siteUrl) ?>" target="_blank" rel="noopener"><?= h($siteUrl) ?></a></span>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit">Logout</button>
      </form>
    </div>

    <form class="card" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_image">
      <h2 style="margin-top:0">Image Upload</h2>
      <p class="muted">Image GitHub er <code>assets/uploads/</code> folder e commit hobe. Upload er pore path ta copy kore tool er Image URL ghore bosao.</p>
      <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required>
      <p><button type="submit">GitHub e Image Upload Koro</button></p>
    </form>

    <form method="post" id="mainForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">

      <div class="card">
        <h2 style="margin-top:0">Channel</h2>
        <label>Channel er naam
          <input type="text" name="channel[name]" value="<?= h($formData['channel']['name'] ?? '') ?>">
        </label>
        <label>Banner image URL
          <input type="text" name="channel[banner]" value="<?= h($formData['channel']['banner'] ?? '') ?>" placeholder="assets/banner.webp ba https://...">
        </label>
        <label>YouTube channel link
          <input type="url" name="channel[youtubeUrl]" value="<?= h($formData['channel']['youtubeUrl'] ?? '') ?>" placeholder="https://youtube.com/@...">
        </label>
      </div>

      <div class="card">
        <h2 style="margin-top:0">SEO</h2>
        <label>Site title
          <input type="text" name="seo[title]" value="<?= h($formData['seo']['title'] ?? '') ?>">
        </label>
        <label>Description
          <textarea name="seo[description]" rows="2"><?= h($formData['seo']['description'] ?? '') ?></textarea>
        </label>
        <label>Keywords
          <input type="text" name="seo[keywords]" value="<?= h($formData['seo']['keywords'] ?? '') ?>">
        </label>
        <label>Share preview image URL (og:image)
          <input type="text" name="seo[ogImage]" value="<?= h($formData['seo']['ogImage'] ?? '') ?>">
        </label>
      </div>

      <h2>Tools</h2>
      <div id="toolsWrap">
        <?php foreach (array_values((array)($formData['tools'] ?? [])) as $i => $t) {
            tool_box((array)$t, $i, $siteUrl);
        } ?>
      </div>
      <p><button type="button" id="addTool">+ Notun Tool Add Koro</button></p>

      <div class="publish-bar">
        <button class="primary" type="submit">GitHub e Publish Koro</button>
      </div>
    </form>

    <template id="toolTemplate">
      <?php tool_box(['title' => 'Notun Tool', 'slug' => '', 'image' => 'assets/placeholder.svg', 'description' => '', 'links' => [['label' => 'Download', 'url' => '']], 'promoCodes' => [], 'videoUrl' => ''], 999, $siteUrl); ?>
    </template>

    <script>
    (function () {
      var wrap = document.getElementById('toolsWrap');

      function slugify(s) {
        return s.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
      }

      // Submit er age shob field er name notun kore sajai (order onujayi)
      function reindex() {
        wrap.querySelectorAll('.tool-box').forEach(function (box, i) {
          box.querySelectorAll('[name]').forEach(function (input) {
            input.name = input.name.replace(/^tools\[\d+\]/, 'tools[' + i + ']');
          });
          ['links', 'promoCodes'].forEach(function (kind) {
            var rows = box.querySelectorAll('[data-rows="' + kind + '"] .row');
            rows.forEach(function (row, j) {
              row.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(
                  new RegExp('\\[' + kind + '\\]\\[\\d+\\]'),
                  '[' + kind + '][' + j + ']'
                );
              });
            });
          });
          var title = box.querySelector('input[name$="[title]"]');
          var legend = box.querySelector('legend');
          if (title && legend) legend.textContent = title.value || 'Notun Tool';
        });
      }

      function bindBox(box) {
        var title = box.querySelector('input[name$="[title]"]');
        var slug = box.querySelector('input[name$="[slug]"]');
        var preview = box.querySelector('.slug-preview');
        if (title && slug) {
          title.addEventListener('input', function () {
            if (!slug.dataset.touched) {
              slug.value = slugify(title.value);
              if (preview) preview.textContent = slug.value;
            }
          });
          slug.addEventListener('input', function () {
            slug.dataset.touched = '1';
            slug.value = slugify(slug.value);
            if (preview) preview.textContent = slug.value;
          });
          if (slug.value) slug.dataset.touched = '1';
        }
      }
      wrap.querySelectorAll('.tool-box').forEach(bindBox);

      wrap.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act]');
        if (!btn) return;
        var box = btn.closest('.tool-box');
        var act = btn.dataset.act;
        if (act === 'del') {
          if (confirm('Ei tool ta delete korba? Publish korlei website theke sore jabe.')) box.remove();
        } else if (act === 'dup') {
          var clone = box.cloneNode(true);
          // Duplicate er slug alada korte hobe, na hole unique check e atkabe
          var slugInput = clone.querySelector('input[name$="[slug]"]');
          if (slugInput) { slugInput.value = slugInput.value + '-copy'; slugInput.dataset.touched = '1'; }
          var preview = clone.querySelector('.slug-preview');
          if (preview && slugInput) preview.textContent = slugInput.value;
          box.after(clone);
          bindBox(clone);
        } else if (act === 'up' && box.previousElementSibling) {
          wrap.insertBefore(box, box.previousElementSibling);
        } else if (act === 'down' && box.nextElementSibling) {
          wrap.insertBefore(box.nextElementSibling, box);
        } else if (act === 'del-row') {
          btn.closest('.row').remove();
        } else if (act === 'add-link' || act === 'add-promo') {
          var kind = act === 'add-link' ? 'links' : 'promoCodes';
          var rowsBox = box.querySelector('[data-rows="' + kind + '"]');
          var row = document.createElement('div');
          row.className = 'row';
          if (kind === 'links') {
            row.innerHTML = '<input type="text" name="tools[0][links][0][label]" placeholder="Label (Download)">' +
              '<input type="url" name="tools[0][links][0][url]" placeholder="https://...">' +
              '<button type="button" data-act="del-row" class="danger">✕</button>';
          } else {
            row.innerHTML = '<input type="text" name="tools[0][promoCodes][0][code]" placeholder="PROMO2026">' +
              '<button type="button" data-act="del-row" class="danger">✕</button>';
          }
          rowsBox.appendChild(row);
        }
        reindex();
      });

      document.getElementById('addTool').addEventListener('click', function () {
        var tpl = document.getElementById('toolTemplate');
        var node = tpl.content.firstElementChild.cloneNode(true);
        wrap.appendChild(node);
        bindBox(node);
        reindex();
        node.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });

      document.getElementById('mainForm').addEventListener('submit', reindex);
    })();
    </script>
  <?php endif; ?>
</div>
</body>
</html>
