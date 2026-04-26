# Getting Started — na de Claude-sessie

Dit is wat er klaar staat en wat jij nog moet doen om de demo te draaien.

## Wat is af

- ✅ PHP MVC scaffold (`app/Core/{Router, Request, Response, View, Env}`)
- ✅ Container-leeslaag + controller (`ContainerReader`, `ContainerController`, views `show.php` + `bestanden.php`)
- ✅ Anthropic-wrapper (cURL + streaming + tool-use + retry)
- ✅ Container-generator met atomic tmp→rename, één gebundelde tool-call, SHA-check
- ✅ 9 componenten (`Hero`, `ProductCard`, `ProductGrid`, `Price`, `SectionHeader`, `StoryBlock`, `SplitFeature`, `ComparisonStrip`, `MakerQuote`)
- ✅ `ThemeResolver` met typografie/kleur/layout/spacing allowlist
- ✅ `PageRenderer` met fail-safe block-dispatch en streaming variant
- ✅ Demo-zoekvenster met reasoning-paneel + live streaming
- ✅ Node MCP-gateway (Streamable HTTP, session state, path-safe)
- ✅ Houtwerk Amsterdam seed (11 producten, seller.md, agent.json, etc.)
- ✅ Design-brief `docs/design/houtwerk-brief.md`
- ✅ Demo-script `docs/demo-script.md`

## Wat je zelf nog moet doen

### 1. Git initialiseren + (later) privé repo
```bash
cd /Users/miran/Desktop/webapps/webvooragents
git init -b main
git add .
git commit -m "feat: initial WebVoorAgents demo scaffold"
```

### 2. Dependencies installeren
```bash
composer install
cd mcp-gateway && npm install && cd ..
```

### 3. `.env` invullen
```bash
cp .env.example .env
# Vul ANTHROPIC_API_KEY
# Laat UPLOAD_EXPECTED_SHA256 leeg tot de seed-Excel is gemaakt
```

### 4. Houtwerk demo-Excel aanmaken
Open Excel/Numbers, maak `storage/seeds/houtwerk-source.xlsx` met de 11 producten uit `products.json` (zie `storage/seeds/README.md` voor de kolommen).

Bereken SHA-256:
```bash
shasum -a 256 storage/seeds/houtwerk-source.xlsx
```

Neem de hash over in `.env` als `UPLOAD_EXPECTED_SHA256`.

### 5. Foto's (optioneel maar sterk aanbevolen)
Zonder foto's voelt Houtwerk visueel leeg. Twee opties:
- **Snel**: laat het placeholder.svg; visueel consistent maar minder wow
- **Beter**: plaats hand-gecureerde foto's in `storage/containers/houtwerk-amsterdam/assets/` volgens `docs/design/houtwerk-brief.md §4`. Per product `{product_id}.jpg`. Werkplaats-hero als `hero.jpg`.

### 6. Draaien
```bash
# Terminal 1 (PHP)
php -S localhost:8000 -t public

# Terminal 2 (MCP gateway)
cd mcp-gateway && node server.js

# Browser
open http://localhost:8000
```

### 7. Claude Desktop MCP koppelen
Zie `README.md` §"Claude Desktop MCP-configuratie". Koppel **vóór** de demo, niet live.

## Bekende beperkingen / TODO

- **Placeholder-afbeeldingen**: vervang `assets/placeholder.svg` met echte foto's voor demo-kwaliteit
- **ComponentCard image-resolve**: alle componenten gebruiken nu `placeholder.svg` voor elk product. Breid uit naar `{product_id}.jpg` met fallback naar placeholder zodra je echte foto's hebt
- **Upload-seed-Excel**: ontbreekt op disk (zie stap 4)
- **Foto's**: zie stap 5
- **MCP-streamable HTTP SDK versie**: check bij `npm install` of `@modelcontextprotocol/sdk ^1.0.4` nog de laatste API gebruikt; passe server.js-imports aan als de SDK is geëvolueerd
- **PHP streaming vs PHP-FPM**: demo draait op `php -S` (single-process) wat streaming soepel maakt. Op PHP-FPM met Caddy moet je zorgen dat `fastcgi_buffering off` / `flush_interval -1` echt doorkomt

## Volgende stappen na de demo

Zie `docs/brainstorms/webvooragents-requirements.md §9` voor de vier vervolgrichtingen (hosted platform / WooCommerce plugin / open-source spec / niet doorzetten).
