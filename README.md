# orvit-tools

YouTube tutorial video te dekhano tool, website link ar promo code er ek jaygar website.
Pure static site — build lage na, server lage na.

## File structure

| File | Kaj |
| --- | --- |
| `index.html` | Public page (user ra eta dekhe) |
| `orvit-rian.html` | Owner er admin panel (`/orvit-rian`) — public page e er link nai |
| `storage.json` | Sob data: channel, SEO, tools, link, promo code |
| `assets/` | Banner ar upload kora cover image |
| `vercel.json` | Vercel config: security header, cache, clean URL |
| `404.html` / `robots.txt` | Not-found page ar search engine rule |

## Vercel e deploy (GitHub diye)

1. Ei folder ta GitHub repo te push koro (repo naam `orvit-tools`, branch `main`).
2. [vercel.com/new](https://vercel.com/new) e giye GitHub repo ta Import koro.
3. Framework Preset: **Other**. Build Command, Output Directory — **kichu bodlabe na** (faka rakho). Deploy chap dao.
4. Deploy shesh hole `https://<project>.vercel.app` e site live. `/orvit-rian` e admin panel.

Repo er `main` branch e jei commit hobe, Vercel nijei notun deploy kore dibe.

## Admin panel theke data bodlano

1. `/orvit-rian` kholo, tool / branding edit kore **Save** chap dao (token thakle nijei live hobe).
2. **Publish** section e GitHub token bosao (repo owner/naam admin panel e already deya ache, nijer ta hole bodlao).
3. **GitHub e Publish Koro** chap dao — `storage.json` commit hobe, Vercel ~1 minute e live kore dibe.

GitHub token: [fine-grained token](https://github.com/settings/personal-access-tokens/new) baniye
shudhu ei repo select koro, **Contents: Read and write** permission dao.
Token kothao save hoy na — shudhu browser tab er memory te thake.

## Image upload

Admin panel e tool cover ba banner er pashe **Upload** button ache. Image resize hoye
`assets/uploads/` e commit hoy, path nijei boshe jay. Upload er por **Save** ar **Publish** chap dite hobe.

## Data kivabe live hoy (instant)

- Public page `storage.json` ar upload kora image **sorasori GitHub theke** pore, tai Vercel deploy er opekkha lage na.
  Admin theke Save korle shathe shathe (khola page o ~1 minute / tab e fire ashle) notun data dekhay.
- GitHub rate limit hoye gele page nijei Vercel er deploy kora `storage.json` e fire jay.
- Likhte (publish / upload) shudhu GitHub token lage — token chhara keu kichu bodlate pare na.
- Repo er owner/naam/branch `index.html` ar `orvit-rian.html` e `orvitbd / orvit-tools / main` hishebe deya ache.
  Onno repo hole duto file e eta bodlano lagbe.
- Repo ta **public** hote hobe (private hole sorasori pora kaj korbe na, Vercel er file e fire jabe).
