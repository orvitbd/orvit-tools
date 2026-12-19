# orvit-tools

YouTube tutorial video te dekhano tool, website link ar promo code er ek jaygar website.
Pure static site — build lage na, server lage na.

## File structure

| File | Kaj |
| --- | --- |
| `index.html` | Public page (user ra eta dekhe) |
| `admin.html` | Owner er admin panel (`/admin`) — public page e er link nai |
| `storage.json` | Sob data: channel, SEO, tools, link, promo code |
| `assets/` | Banner ar upload kora cover image |
| `vercel.json` | Vercel config: security header, cache, clean URL |
| `404.html` / `robots.txt` | Not-found page ar search engine rule |

## Vercel e deploy (GitHub diye)

1. Ei folder ta GitHub repo te push koro (repo naam `orvit-tools`, branch `main`).
2. [vercel.com/new](https://vercel.com/new) e giye GitHub repo ta Import koro.
3. Framework Preset: **Other**. Build Command, Output Directory — **kichu bodlabe na** (faka rakho). Deploy chap dao.
4. Deploy shesh hole `https://<project>.vercel.app` e site live. `/admin` e admin panel.

Repo er `main` branch e jei commit hobe, Vercel nijei notun deploy kore dibe.

## Admin panel theke data bodlano

1. `/admin` kholo, tool / branding edit kore **Save** chap dao.
2. **Publish** section e GitHub token bosao (repo owner/naam admin panel e already deya ache, nijer ta hole bodlao).
3. **GitHub e Publish Koro** chap dao — `storage.json` commit hobe, Vercel ~1 minute e live kore dibe.

GitHub token: [fine-grained token](https://github.com/settings/personal-access-tokens/new) baniye
shudhu ei repo select koro, **Contents: Read and write** permission dao.
Token kothao save hoy na — shudhu browser tab er memory te thake.

## Image upload

Admin panel e tool cover ba banner er pashe **Upload** button ache. Image resize hoye
`assets/uploads/` e commit hoy, path nijei boshe jay. Upload er por **Save** ar **Publish** chap dite hobe.
