---
title: Houtwerk Amsterdam — design-brief
status: baseline
date: 2026-04-24
scope: beperkt tot Houtwerk (seed-container); andere containers krijgen een eigen brief
---

# Houtwerk Amsterdam — design-brief

> Dit document is voorwaarde voor Unit 2. Het legt vast wat de AI mag kiezen en wat vast ligt, zodat zowel de handgemaakte seed als elke on-the-fly gegenereerde pagina visueel cohesief voelt — niet als generiek Tailwind/SaaS.

## 1. Merkgevoel in één zin

*"Eén maker op de Oostelijke Eilanden, werkt in eigen werkplaats met Frans eikenhout en walnoot, levert meubels voor mensen die niet van haast houden."*

Tone: warm, concreet, niet-opsmukkend. Eerlijk over onvolmaaktheden ("één knoop die ik niet heb weggewerkt"). Geen marketing-superlatieven. Nederlands, tutoyeren, zinnen van ≤15 woorden.

## 2. Typografie

**Display** (hero, section-headers, grote quotes):
- Primair: **Instrument Serif** (Google Fonts) — editorial, iets van eigenwijs
- Alternatief toegestaan: **Fraunces** — als een pagina wat "warmer" moet voelen

**Body** (productomschrijvingen, seller.md-tekst):
- **Inter** (Google Fonts) — neutraal, leesbaar, blijft onder de display staan

**Allowlist `theme.typography_pair`** (vrij te kiezen door Claude):
- `instrument-serif-inter` *(default, editorial)*
- `fraunces-inter` *(warmer, storytelling)*
- `fraunces-fraunces` *(expressief, alleen voor sterke narrative-intent)*

Letterspacing: `-0.02em` op display, default op body.

## 3. Kleurpalette (5 tokens)

Allowlist voor `theme.accent_color`; andere kleuren altijd uit de wood/stone scale.

| Token | Value | Gebruik |
|-------|-------|---------|
| `background` | `stone-50` (#faf7f2 variant) | pagina-achtergrond |
| `surface` | `white` | cards, blokken |
| `ink` | `stone-900` | primaire tekst |
| `muted` | `stone-500` | meta, bijschriften, captions |
| `accent` | kies uit: `wood-700` (default), `wood-800`, `amber-700`, `olive-700` | links, CTA's, highlight |

Tailwind `wood` scale is in `layout.php` gedefinieerd. Vermijd: zwart/wit puur, pastel-accenten, gradient-backgrounds, blauw/violet.

## 4. Fotostijl-directive

Elke productfoto voldoet aan:

- **Natuurlijk licht**, geen studio-ringflash-look
- **Werkbank-setting** of neutrale houten/linnen achtergrond; geen witte product-op-wit
- **3:2 crop**, 1600×1067 px minimum
- **Rekwisieten** mogen: linnen doek, ijzeren beitel, bijschaafsel, plant in terracotta. **Niet**: mensen, branding, stockfoto-energie (gezinsdiner aan de tafel = nee)
- **Tone**: warm, niet te geel, contrast rustig

Voor de demo: gebruik één Unsplash-collectie per meubelcategorie of koop een cohesive Stocksy-set. **Nooit** losse Pexels-foto's mixen — uitkomst is onvermijdelijk visueel onsamenhangend.

Hero-foto (boven seller.md): wijde werkplaats-shot, makersgereedschap zichtbaar, geen gezicht. 21:9 crop, 2400×1030 px.

## 5. Layout-personalities

Allowlist voor `theme.layout_personality` (Claude mag kiezen op basis van zoekintent):

| Personality | Sfeer | Wanneer |
|-------------|-------|---------|
| `editorial` *(default)* | Ruime marges, grote titels, tekst domineert | Zoekopdracht met narrative-intent ("handgemaakte tafels met verhaal") |
| `product` | Grid-first, compacter, functioneel | Zoekopdracht met filter-intent ("eettafels onder €500") |
| `portfolio` | Beeld-eerst, minimale tekst, split-features | Zoekopdracht met visuele intent ("toon walnoot") |
| `classifieds` | Lijst-gericht, ruwer, advertentie-sfeer | Zoekopdracht met scan-intent ("alle producten op voorraad") |

## 6. Spacing-rhythm

Allowlist voor `theme.spacing_rhythm`:

- `compact` — `py-8`, `gap-4`, `gap-y-6`
- `ruim` *(default)* — `py-16`, `gap-8`, `gap-y-12`
- `expressief` — `py-24`, `gap-12`, `gap-y-20`

Grenzen: niet mengen binnen één pagina; eenmaal gekozen, overal.

## 7. Tone-voorbeelden (voor seller.md en story-blocks)

Gebruik deze als stemreferentie. Laat AI de voorbeelden in de context van `agent.json` toevoegen zodat ze doorklinken in verrijkte content.

> *"Elke tafel heeft één knoop die ik niet heb weggewerkt — zo weet je dat het hout heeft geleefd."*

> *"Ik werk met Frans eiken omdat het trager droogt. Dat scheelt later scheuren."*

> *"Een stoel moet aanvoelen alsof iemand er net uit is opgestaan."*

> *"Geen twee ladekasten zijn precies hetzelfde. Dat is de bedoeling."*

## 8. Wat NIET mag (anti-slop tripwires)

- Gradient-backgrounds, neon-accenten, 3D-iconen
- "Powered by AI"-badges, glinsterende emoji, pastel rounded-3xl alles
- Stockfoto van lachend gezin aan de eettafel
- Corporate marketing-taal: "premium ambachtelijke kwaliteit", "authentieke beleving", "tijdloze eleganten"
- Vage positioneringsclaims: "voor ieder interieur", "voor elk budget"

## 9. Seed-content plan (10-12 producten)

Categorieën:
- **Eettafels** (3-4 stuks, €550-€1400): eik, walnoot, verschillende lengtes
- **Stoelen** (3 stuks, €220-€380): scandinavische stijl, eik/es
- **Kasten** (2 stuks, €980-€1450): walnoot, ladenkast + boekenkast
- **Klein werk** (2-3 stuks, €85-€240): hakblok, kruk, wandplank

Elke productnaam kort (2-3 woorden) en concreet ("Eikentafel Oost", "Walnoot Ladekast", niet "Tafel Model A").

## 10. Meta

- Naam: Houtwerk Amsterdam
- Locatie: Oostelijke Eilanden, Amsterdam
- Opgericht: fictief, ~2019
- Maker: één persoon (geslachtloos; laat naam open)
- KvK: fictief, gebruik `00000000` als placeholder
- Taal: Nederlands

## 11. Controleer voor Unit 2

- [ ] Typografie-pairs getest: Instrument Serif + Inter valt goed uit in `layout.php`?
- [ ] Kleurpalette geïntegreerd in Tailwind config in `layout.php`?
- [ ] 10-12 producten-ideeën vastgelegd (namen + prijzen + categorieën)?
- [ ] Foto-bron gekozen (Unsplash-collectie of Stocksy-set)?
- [ ] Seller-verhaal-concept: 150-200 woorden, tone volgens §7?
