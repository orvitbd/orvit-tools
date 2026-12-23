# OrViT tOoLs — Tools Website (Vercel + PHP Admin, Token Chara)

YouTube tutorial er tool, website link ar promo code share korar website.
Design strict **black & white** (monochrome), light + dark theme.
Prottek tool er alada customized share link ache, jemon:

```
https://tomar-project.vercel.app/tool/guild-glory-file
```

Share korle WhatsApp/Facebook e oi tool er nijer title, description ar
image shoho preview ashe (`api/tool.js` server-side OG meta banay).

## Bebostha ta ki

- **Public website** Vercel e chole (GitHub repo `orvitbd/orvit-tools` theke).
- **Admin** alada PHP file, PHP hosting e (jemon `orvit.gt.tc`) chole.
  **GitHub token ba config.php kichui lagbe na.**
- Admin save korle PHP hosting er `storage.json` file tai update hoy.
- Vercel site prothome `https://orvit.gt.tc/data.php` theke live data ney;
  sheta na pele repo er `storage.json` fallback hishebe use kore.
  Tai admin e save korlei website e notun data dekhabe, redeploy lagbe na.
- Index ba public page e kono admin link nai. Admin e dhukte hobe sorasori
  `admin.php` link diye (bookmark kore rakho).

## Setup

### 1) Vercel (public website)

1. Vercel e **Add New → Project**, GitHub theke `orvitbd/orvit-tools` import koro.
2. Framework Preset: **Other**, Root Directory: `./`,
   Build Command / Output Directory khali, Environment Variable lagbe na.
3. **Deploy** chap dao.

### 2) PHP hosting (admin)

PHP hosting er `htdocs` (ba public_html) folder e ei 3 ta file bosao:

- `admin.php`
- `data.php`
- `storage.json`

Sathe `assets/uploads/` folder baniye writable kore rakho (image upload er jonno;
admin nijeo bananor chesta kore). `storage.json` file tao writable thakte hobe.

Tarpor browser e jao: `https://orvit.gt.tc/admin.php`

- **Login password: `RIAN`**
- Tool add/edit/delete/duplicate/reorder, custom slug, image upload,
  multiple website link, multiple promo code, tutorial link,
  channel ar SEO — shob admin thekei bodlano jabe.
- **Save koro** chap dile `storage.json` update hobe
  (ager copy `storage.json.bak` hishebe theke jay).

## Sotorkota ⚠️

- Repo ta **public**, ar password `RIAN` khub durbol ar shohoje guess kora jay.
  Admin link jane emon keu password guess kore tool bodle dite pare.
  **Pore obosshoi shokto password diye bodle nio** — `admin.php` er
  `ADMIN_PASS_HASH` line e notun bcrypt hash bosalei hobe
  (PHP te `password_hash('notun-pass', PASSWORD_DEFAULT)` diye hash banano jay).
- 5 bar vul password dile admin 5 minute lock thake, tobuo durbol password risk.
- `storage.json` public data — ekhane password/token jatiyo kichu rekho na.

## File gula

| File | Kaj |
|---|---|
| `index.html` | Homepage (shudhu tool image + title, search) |
| `tool.html` | Detail page fallback |
| `assets/style.css` | Black & white premium theme (light/dark) |
| `assets/app.js` | Data load (data.php first, storage.json fallback), share menu |
| `api/tool.js` | `/tool/<slug>` custom share link + OG meta |
| `storage.json` | Channel, SEO ar shob tool er data |
| `vercel.json` | Vercel rewrite/config |
| `admin.php` | PHP admin (token chara, password login) |
| `data.php` | storage.json CORS shoho live serve kore |
| `config.example.php` | Ar lage na — shudhu note |

## Note

- Homepage e shudhu tool er image ar title dekhay; link/promo code detail
  page e click korle ashe.
- Share button e proper share menu ache: WhatsApp, Facebook, Telegram, X,
  Email, Link Copy, Sob Info Copy (mobile e More Apps o).
- Admin theke upload kora image `assets/uploads/` e jay ar full URL
  (`https://orvit.gt.tc/assets/uploads/...`) hishebe save hoy,
  tai Vercel site eo image dekhabe.
