# OrViT tOoLs — Tools Website (Vercel + PHP Admin)

YouTube tutorial er tool, website link ar promo code share korar website.
Prottek tool er alada customized share link ache, jemon:

```
https://tomar-project.vercel.app/tool/guild-glory-file
```

Share korle WhatsApp/Facebook e oi tool er nijer title, description ar
image shoho preview dekhabe.

## Age ekta guruttopurno kotha bujho

**Public website Vercel e cholbe, kintu `admin.php` Vercel e cholbe na.**
Vercel native PHP run kore na. Tai bebostha ta emon:

- **Public website** (index.html, tool page, storage.json) → GitHub repo
  theke **Vercel** e run hobe.
- **Admin panel** (`admin.php` + `config.php`) → alada **PHP hosting** e
  bosate hobe (jekono sosta/free PHP hosting, ba nijer domain er hosting).
- Admin theke Publish korle admin GitHub API diye repo er `storage.json`
  update/commit kore. GitHub e commit holei **Vercel auto redeploy** kore,
  tai website nije thekei update hoye jay. Export/import er jhamela nai.

Website er index ba onno public page e **kono Admin link dekhabe na**.
Admin panel alada PHP hosting e thakbe; tumi sorasori tar `admin.php`
link khule login korba. Viewer ra website theke admin er link pabe na.

## File gula ki ki

| File | Kaj |
|---|---|
| `index.html` | Homepage — shudhu tool er image ar title, search, banner header |
| `tool.html` | Local preview er jonno detail page (live e custom link use hobe) |
| `api/tool.js` | Vercel function — `/tool/<slug>` custom link e per-tool share preview shoho detail page |
| `vercel.json` | `/tool/:slug` rewrite ar cache setting |
| `storage.json` | Shob data — channel, SEO, tools (JSON only, database nai) |
| `assets/style.css`, `assets/app.js` | Design ar homepage/detail er kaj |
| `assets/placeholder.svg` | Tool er image na thakle ei placeholder dekhabe |
| `admin.php` | Admin panel (PHP hosting er jonno) |
| `config.example.php` | Admin config er namuna — copy kore `config.php` banao |
| `.gitignore` | `config.php` jate bhuleo GitHub e na jay |

## Setup — step by step

### 1. GitHub repo te code push koro

Ei folder er shob file `orvitbd/orvit-tools` repo er root e push koro.
**`config.php` push koro na** (`.gitignore` e ache, tobuo kheyal rekho).
`admin.php` ar `config.example.php` repo te thakle problem nai — ogulay
kono secret nai.

### 2. Vercel e import koro

1. [vercel.com](https://vercel.com) e login kore **Add New → Project**.
2. GitHub theke `orvit-tools` repo select koro.
3. Framework preset: **Other**. Build command / output folder kichu lagbe na.
4. **Deploy** chap dao. Website live hoye jabe, jemon
   `https://orvit-tools.vercel.app`

### 3. GitHub token banao (admin er jonno)

1. GitHub → **Settings → Developer settings → Fine-grained tokens →
   Generate new token**.
2. Repository access: **Only select repositories → orvit-tools**.
3. Permissions: **Contents → Read and write**. Onno kichu dio na.
4. Token ta copy kore rakho — eta shudhu `config.php` te bosbe,
   public code ba JSON e kokhono na.

### 4. PHP hosting e admin bosao

1. PHP hosting e `admin.php` upload koro.
2. `config.example.php` copy kore `config.php` banao, tarpor value bosao:
   - Password hash banao (PHP terminal e):
     ```bash
     php -r "echo password_hash('tomar-strong-password', PASSWORD_DEFAULT), PHP_EOL;"
     ```
     Hash ta `admin_password_hash` e bosao. Plain password likho na.
   - `github_token` e uporer token bosao.
   - `site_url` e tomar Vercel website er URL bosao.
3. `config.php` o admin.php er pashei upload koro.
4. Browser e `https://tomar-php-hosting/admin.php` khule login kore dekho.

### 5. Admin link nijer kache rakho

Website e kono Admin link dekhabe na. PHP hosting er `admin.php` link ta
bookmark kore rakho, shudhu tumi oi link diye login korba.

## Prottek din er use

1. Bookmark kora `admin.php` link khule login koro.
2. Tool add/edit koro:
   - **Custom slug** — share link er shesh ongsho. Shudhu chhoto hater
     English letter, number ar hyphen. Prottek tool er slug alada hote
     hobe, admin nijei check kore dibe.
   - Ekta tool e ekadhik website link ar ekadhik promo code deya jabe.
   - Image: URL bosao, ba **Image Upload** theke upload kore path ta
     copy kore Image URL ghore bosao.
   - Upre/Niche button diye order bodlao, Duplicate/Delete o ache.
3. **GitHub e Publish Koro** chap dao.
4. 1–2 minute er moddhe Vercel auto redeploy kore website update kore dibe.
5. Tool er custom link copy kore video description e ba share menu theke
   share koro.

## Security note

- `config.php` te password hash ar GitHub token thake — ei file GitHub e
  ba public jaygay kokhono rekho na.
- Token shudhu `orvit-tools` repo er Contents permission diye banao,
  jate token leak holeo onno kichu khoti na hoy.
- Admin password strong rakho. 5 bar bhul password dile admin 5 minute
  login bondho rekhe dey.
- `storage.json` public file — viewer ra porte parbe, kintu edit korte
  parbe na. Tate kono password/token rekho na.

## Local e test korte chaile

```bash
cd orvit-tools-vercel
python3 -m http.server 8000
# browser e http://localhost:8000
```

Local e tool card e click korle `tool.html?slug=...` page khulbe.
Live Vercel site e custom link `/tool/<slug>` kaj korbe.
