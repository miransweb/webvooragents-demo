---
title: WebVoorAgents — demo-script (3-5 minuten walkthrough)
audience: Miran (zelfgebruik), sparringpartners, eventuele pilot-klanten
duration: 3-5 minuten
---

# Demo-script

Een gespreksgids voor wanneer je iemand door de demo heen praat. Elke stap heeft (a) wat je opent, (b) wat je zegt, (c) welke vraag je verwacht.

---

## Voor je begint (1 minuut setup)

1. Terminal 1: `php -S localhost:8000 -t public`
2. Terminal 2: `cd mcp-gateway && node server.js`
3. (Optioneel) Terminal 3: `caddy run --config Caddyfile`
4. Claude Desktop open, met `webvooragents-houtwerk` al gekoppeld (niet live koppelen tijdens de demo — te veel friction).
5. Tab open op `http://localhost:8000`
6. Doe één demo-zoekopdracht zelf vóór de kijker er is ("eiken eettafels") zodat Claude warm is.

> **Tip**: de MCP-gateway koppelen in Claude Desktop kost 60-90s live. Dat kost 20-30% van je demo-budget. Voorkoppel het altijd.

---

## Stap 1 — De premise (30 sec)

**Open:** `http://localhost:8000` (home).

**Zeg:**
> "Ik onderzoek een idee. Over een paar jaar bezoeken mensen geen websites meer — ze vragen een AI-agent iets, en die regelt de rest. Dat betekent dat verkopers niet meer nodig hebben hoe ze presenteren, alleen welke data ze beschikbaar maken. Ik wilde zien of dat klopt. Dit is de demo die ik daarvoor bouwde."

**Klik:** CTA 1 "Zie de shop" → `/c/houtwerk-amsterdam`.

---

## Stap 2 — De container als bron (45 sec)

**Zeg tijdens scrollen:**
> "Dit is Houtwerk Amsterdam — een fictieve meubelmaker. Wat je ziet is geen website die ik heb gebouwd. Het is een container — een map met losse bestanden — die voor mensen rendert als dit, maar voor AI-agents leesbaar is als ruwe data."

**Klik:** "Bekijk 16 containerbestanden →" → `/c/houtwerk-amsterdam/bestanden`.

**Zeg:**
> "Dit is wat er echt is. Geen database, geen CMS. `products.json` voor agents, `seller.md` voor de context van de verkoper, `agent.json` voor tone-of-voice. Klik bijvoorbeeld eens op `agent.json`."

**Klik:** `agent.json` — iframe opent.

**Verwachte vraag:** *"Maar dit is toch gewoon een webshop met extra bestanden?"*

**Antwoord:** "Bijna. Het verschil komt straks — wanneer we het aan Claude geven."

---

## Stap 3 — De upload-magie (60 sec)

**Klik:** Navigatie "Upload-flow" → `/demo/upload`.

**Zeg:**
> "Hoe maakt een verkoper zo'n container? Je uploadt één Excel. AI doet de rest in één call."

**Sleep:** `storage/seeds/houtwerk-source.xlsx` op de dropzone.

**Zeg tijdens de 8-12 seconden wachttijd:**
> "In één Claude-call: de rijen worden genormaliseerd naar `products.json`, het verhaal van de maker wordt opgewerkt, `agent.json` bepaalt hoe AI mag praten namens deze verkoper, `discovery.json` legt keywords vast voor vindbaarheid. De verkoper deed *alleen* een Excel."

**Resultaat:** ge-gegenereerde container-bestanden view.

**Verwachte vraag:** *"Wat als iemand een andere Excel uploadt?"*

**Antwoord:** "Voor deze demo alleen de meegeleverde, via SHA-check. In productie zou hier auth en moderation omheen moeten — maar dat is een productvraag, niet een hypothese-vraag."

---

## Stap 4 — Het 'magische' zoeken (60 sec)

**Klik:** Navigatie "Zoek live" → `/demo/search?container=houtwerk-amsterdam`.

**Type:** "iets walnoots onder duizend euro"

**Druk op:** Zoek live.

**Zeg tijdens de 5-8 seconden wachttijd:**
> "Wat je nu ziet gebeuren: Claude bouwt rechtstreeks uit de container een op-maat-pagina. Niet uit een template die ik heb gemaakt — live, nu, voor deze specifieke vraag. De layout, de volgorde, de hiërarchie: dat bepaalt Claude. Ik heb alleen de bouwblokken gedefinieerd."

**Wijs op:** "AI aan het denken" paneel tijdens wachten.

**Wijs op** (als pagina klaar is): de layout-personality (`editorial` / `product` / `portfolio` / `classifieds`) kiest Claude obv de vraag.

**Vervolg:** Type iets anders, bv. "heb je iets voor in de keuken?"

**Zeg:**
> "Andere vraag, andere layout. Zelfde container. De container is de bron van waarheid; elke pagina is een afgeleide."

**Verwachte vraag:** *"Hoe weet jij dat dit goede pagina's zijn?"*

**Antwoord:** "Ik heb 9 componenten gedefinieerd en een design-language-allowlist. Claude mag daarbinnen variëren. Dat voorkomt AI-slop — geen generieke gradient-cards — maar laat ruimte voor echte variatie per vraag."

---

## Stap 5 — De punch (45 sec) — agent-koppeling

**Switch:** naar Claude Desktop (voorgekoppeld).

**Type in Claude:** *"Welke eiken meubels heeft Houtwerk Amsterdam onder €600?"*

**Zeg terwijl Claude antwoordt:**
> "Dit is de punch van de hypothese. Claude praat niet met mijn website. Claude leest rechtstreeks de container via MCP. Er is geen HTML in de loop. De pagina van net is eigenlijk een *menselijk afgeleide* van hetzelfde wat Claude nu doet — maar Claude had die pagina ook niet nodig."

**Verwachte reactie:** *"Dus de pagina is eigenlijk overbodig als je zelf een AI hebt?"*

**Antwoord:** "Precies dat is de hypothese. En dat is waarom de containers een format moeten worden, niet de website."

---

## Stap 6 — Wat nu (30 sec)

**Zeg:**
> "Dit is een demo, geen product. Wat ik zoek uit de gesprekken daarna is: is dit plausibel genoeg om te blijven bouwen, of blijft deze demo gewoon een demo? Er zijn vier richtingen waarin dit verder kan — een gehost container-platform, een WooCommerce-plugin die bestaande shops agent-leesbaar maakt, een open-source spec voor het format, of niet doorzetten. Wat ik hoor van jou helpt me kiezen."

**Stop.**

---

## Reserveverhalen (als je tijd over hebt)

### "Waarom géén website-builder-stijl?"
> "Omdat deze hypothese impliceert dat websites zelf overbodig worden. Een website-builder bouwt het ding dat mogelijk verdwijnt. Ik bouw de bron die blijft."

### "Waarom niet Shopify?"
> "Shopify biedt sinds 2024 een MCP-endpoint. Dus als websites blijven, heeft Shopify dit opgelost. Als websites verdwijnen, heb je een los container-format nodig — los van CMS, los van een webshop-platform. Dat gat is wat deze demo uitlegt."

### "Wat vind je van het AI-slop risico?"
> "Dat is precies de reden dat de AI alleen een JSON-tree mag genereren en niet raw HTML. Ik heb 9 bouwblokken en een design-allowlist. Claude kiest binnen die grenzen. Als ik Claude raw HTML zou laten schrijven, had je gelijk — dan werd dit generieke gradient-card-spam."

### "Wat als Claude iets verzint dat niet bestaat?"
> "Als Claude een product_id noemt die niet in `products.json` zit, dan laat `PageRenderer` die plek leeg. Dat is een bewuste fail-safe. In productie zou ik daar een retry + graceful fallback in zetten."

---

## Checklist vóór de demo

- [ ] `.env` heeft geldige `ANTHROPIC_API_KEY`
- [ ] `UPLOAD_EXPECTED_SHA256` is gevuld
- [ ] PHP + Node processen draaien
- [ ] Claude Desktop is voorgekoppeld
- [ ] Eerste demo-zoekopdracht is warm gelopen
- [ ] Browser heeft geen extra tabs/distractie
- [ ] Wifi is stabiel (Anthropic API heeft internet nodig)
