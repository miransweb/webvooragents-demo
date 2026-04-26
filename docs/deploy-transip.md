---
title: Deploy op TransIP shared hosting
last_updated: 2026-04-25
---

# Deploy op TransIP shared hosting

Doel: de demo online zetten op een TransIP shared hosting account zonder extra kosten,
veilig genoeg voor publieke blootstelling.

## Twee deployment-scenarios

### Scenario A (aanbevolen — eenvoudigst)

Hele project in `public_html` (of een subfolder zoals `public_html/wva/`).
De project-root `.htaccess` rewriret alles naar `public/index.php` en blokkeert
toegang tot `app/`, `config/`, `vendor/`, `storage/`, `.env`.

```
~/public_html/wva/             ← (of direct in public_html als deze app op de root komt)
  ├── .htaccess                ← rewrite + deny
  ├── app/                     (denied)
  ├── config/                  (denied)
  ├── vendor/                  (denied)
  ├── storage/                 (denied — writable voor PHP)
  ├── .env                     (denied)
  ├── composer.json            (denied)
  └── public/
      ├── .htaccess            ← static files / index.php fallback
      ├── index.php
      ├── css/
      └── js/
```

Geen pad-wijzigingen in `index.php` nodig — werkt out-of-the-box.

### Scenario B (strenger — project buiten web-root)

Project in `~/webvooragents/`, alleen `public/`-inhoud in `~/public_html/`.
Vereist aanpassen van `index.php` zodat het naar de juiste parent-pad wijst.

```
~/webvooragents/                ← buiten web-root
  ├── app/
  ├── config/
  ├── storage/
  ├── vendor/
  └── .env

~/public_html/wva/
  ├── index.php                 ← uit public/, met aangepast pad naar parent
  ├── .htaccess                 ← uit public/.htaccess
  ├── css/
  └── js/
```

Voor scenario B: in `~/public_html/wva/index.php` wijzigen:

```php
$root = $_SERVER['HOME'] . '/webvooragents';
require_once $root . '/vendor/autoload.php';
// Env::load($root . '/.env'); etc — gebruik $root voor alle paden
```

## Stappenplan

### 1. Lokaal bouwen

```bash
composer install --no-dev --optimize-autoloader
```

`vendor/` wordt zonder dev-dependencies (PHPUnit etc.) gebouwd. Niet uploaden:
`mcp-gateway/`, `storage/seeds/`, `docs/`, `node_modules/`, `.git/`.

### 2. SHA-256 verifiëren van demo-Excel

```bash
shasum -a 256 storage/seeds/houtwerk-source.xlsx
```

Dit moet matchen met `UPLOAD_EXPECTED_SHA256` in `.env`. Als de Excel ooit
wijzigt, vergeet niet de hash bij te werken.

### 3. Uploaden naar TransIP

Via SFTP of het TransIP control panel:

| Lokaal | Server |
|---|---|
| `app/`, `config/`, `vendor/`, `storage/`, `.env`, `composer.json` | `~/webvooragents/` (buiten public_html) |
| `public/index.php`, `public/.htaccess`, `public/css/`, `public/js/` | `~/public_html/wva/` (of root van public_html) |
| `.htaccess` (root) | `~/webvooragents/.htaccess` (extra deny-laag) |

### 4. `index.php` aanpassen voor de nieuwe pad-structuur

Op de server: open `~/public_html/wva/index.php` en wijzig de eerste regels zodat
ze naar de project-root buiten public_html wijzen:

```php
<?php
declare(strict_types=1);

$root = $_SERVER['HOME'] . '/webvooragents';
require_once $root . '/vendor/autoload.php';

// rest blijft gelijk — gebruikt $root variabele
```

(Of behoud `dirname(__DIR__)` als je app/ in public_html laat staan, met de
ROOT-`.htaccess` als enige bescherming. Aanbevolen: app/ buiten public_html.)

### 5. `.env` aanmaken op server

```bash
cp .env.production.example .env
nano .env
```

Vul `ANTHROPIC_API_KEY` in. **Verifieer**: `APP_ENV=production` en
`APP_DEBUG=false`.

### 6. Permissies

```bash
chmod -R 755 ~/webvooragents
chmod -R 775 ~/webvooragents/storage   # writable voor PHP-process
chmod 600 ~/webvooragents/.env         # alleen jouw user kan lezen
```

### 7. PHP-versie controleren

In het TransIP control panel: zet PHP voor de map op **PHP 8.2 of hoger**.

### 8. Smoke test

```bash
curl -sI https://jouw-domein.example.com/
# Verwacht: HTTP 200, X-Powered-By niet gepresent, Strict-Transport-Security gezet
curl -s https://jouw-domein.example.com/.env
# Verwacht: 403 Forbidden (komt door .htaccess in root)
```

## Beveiligingschecklist (na deploy)

- [ ] `https://JOUW-DOMEIN/.env` → 403 Forbidden
- [ ] `https://JOUW-DOMEIN/composer.json` → 403 Forbidden
- [ ] `https://JOUW-DOMEIN/app/Controllers/UploadDemoController.php` → 403 Forbidden
- [ ] `https://JOUW-DOMEIN/storage/containers/houtwerk-amsterdam/seller.md` → 403 Forbidden
- [ ] Trigger een PHP-fout (bv. ongeldige route met debug aan) → mag GEEN stack trace tonen
- [ ] Spam 10 zoekopdrachten in 60s → 9e+ moet `429 Too Many Requests` geven
- [ ] Probeer ander bestand uploaden dan `houtwerk-source.xlsx` → SHA-256 mismatch error
- [ ] Probeer `POST /c/demo-foo/seller/regenerate` (random demo-slug) → 403
- [ ] Header `Content-Security-Policy` aanwezig op `/`
- [ ] Header `X-Frame-Options: DENY` aanwezig
- [ ] Header `Strict-Transport-Security` aanwezig (alleen op HTTPS)
- [ ] Header `X-Powered-By` afwezig

## Wat niet kan op TransIP shared

- **Node MCP-gateway** — TransIP shared draait alleen PHP. De Node-microservice in
  `mcp-gateway/` werkt niet hier; voor MCP-koppeling heb je een VPS nodig.
- **Caddy reverse proxy** — niet beschikbaar op shared hosting; `.htaccess`
  vervangt de reverse proxy.
- **Cron jobs** — TransIP shared heeft beperkte cron-mogelijkheden. De
  `ContainerJanitor` werkt opportunistisch op page-load (geen cron nodig).

## Wat te doen bij misbruik

`storage/ratelimit/` toont per-IP request-history. Bij vermoeden van abuse:

```bash
ls -la ~/webvooragents/storage/ratelimit/
# IP-hashes met meeste hits → blokkeren via .htaccess Require
```

Voorbeeld in `~/public_html/wva/.htaccess`:

```apache
<RequireAll>
    Require all granted
    Require not ip 1.2.3.4
</RequireAll>
```

## Periodiek

- **Anthropic-key roteren** bij vermoeden van leak (via `console.anthropic.com`).
- **Storage opruimen** — `ContainerJanitor` doet dit automatisch, maar inspecteer
  eens per maand `storage/containers/` op vreemde demo-* mappen.
- **Logs bekijken** — TransIP control panel → toegangslogs voor opvallende
  patronen (veel 429's, veel 403's op `/seller/regenerate`).
