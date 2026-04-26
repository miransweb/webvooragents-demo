# WebVoorAgents — reference implementation

> A working website that AI agents read directly. Reference implementation
> of the [WebVoorAgents container format](https://github.com/Miransweb/webvooragents-spec).

**Live demo:** [webvooragents.nl](https://webvooragents.nl)
**Format spec:** [Miransweb/webvooragents-spec](https://github.com/Miransweb/webvooragents-spec)
**Author:** [Miran](https://github.com/miransweb) · 2026-04-26
**License:** MIT

## What this is

A small Dutch furniture-maker site (*Houtwerk Amsterdam*) where nothing is
hand-coded HTML. The "shop" is a directory of structured files an agent can
read. A human visiting the URL gets a visual rendering generated on demand
by Claude — the same files, a different surface.

This repository contains:

- **PHP MVC app** (`app/`, `public/`) — serves the container, renders pages
  on demand from typed component blocks
- **Node MCP gateway** (`mcp-gateway/`) — optional, exposes the container as
  MCP resources so agents can read it via that protocol
- **Seed container** (`storage/containers/houtwerk-amsterdam/`) — the
  example container from the spec, with curated photos
- **Demo flows** — upload (Excel + 3-line blurb → AI-generated container) and
  live search (natural-language query → AI-rendered page)

For the *why* behind the format, see the spec's
[`MANIFEST.md`](https://github.com/Miransweb/webvooragents-spec/blob/main/MANIFEST.md).

## What you'll need

- PHP 8.2+
- Composer
- Node 20+ (only if you want to run the MCP gateway)
- An [Anthropic API key](https://console.anthropic.com)

## Quick start

```bash
git clone https://github.com/Miransweb/webvooragents-demo.git
cd webvooragents-demo

# PHP dependencies
composer install

# Optional: MCP gateway
cd mcp-gateway && npm install && cd ..

# Configure
cp .env.example .env
# Open .env and fill in ANTHROPIC_API_KEY
# UPLOAD_EXPECTED_SHA256 is already set for the bundled houtwerk-source.xlsx
```

### Running locally

```bash
# PHP server (workers needed for SSE streams)
PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000 -t public public/index.php

# Open http://localhost:8000
```

## What the demo shows

| Route | What happens |
|---|---|
| `/` | Hypothesis + entry to the three demo flows |
| `/c/houtwerk-amsterdam` | The seed shop, rendered for human eyes (server-side) |
| `/c/houtwerk-amsterdam/bestanden` | The container's raw files — what an agent sees |
| `/demo/upload` | Drop an Excel + write 3 lines → AI generates a complete container in one call |
| `/demo/search` | Ask a question → AI builds a fresh page from typed blocks for that query |
| `/preview` | The latest demo-upload, with seed photos as fallback assets |

## Architecture sketch

```
HTTP request
    │
    ▼
public/index.php           front controller
    │
    ▼
Router → Controller        ContainerController, UploadDemoController, SearchDemoController
    │
    ▼
ContainerReader            reads typed files from storage/containers/{slug}/
    │
    ▼
Component renderers        Hero, ProductCard, ProductGrid, SplitFeature,
                           ComparisonStrip, MakerQuote, StoryBlock,
                           SectionHeader, Price (each with its own JSON schema)
    │
    ▼
PageRenderer               assembles a page from a Claude-emitted block tree
                           (server-side, with htmlspecialchars on all props)
    │
    ▼
Response                   HTML or SSE stream
```

The Claude-emitted **block tree** is structured output — Claude produces a
list of `{type, props}` objects via tool use. The renderer enforces a typed
schema; props are escaped server-side. There is no raw HTML from the model
in the response.

## Production deploy

See [`docs/deploy-transip.md`](docs/deploy-transip.md) for shared-hosting
deployment instructions (TransIP / Apache). Notes:

- `.htaccess` rewrites all requests to `public/index.php` and blocks
  sensitive paths (`/app`, `/vendor`, `/config`, `/.env`)
- Headers: CSP without `unsafe-eval` (uses `@alpinejs/csp` build), HSTS,
  X-Frame-Options, Referrer-Policy
- Rate limiting via file-based sliding window (`storage/ratelimit/`)
- Container janitor auto-removes demo uploads after 60 minutes and
  reverts adversarial changes to the seed seller.md after 30 minutes

## Security choices worth knowing

- **Upload allowlist** — only the bundled `houtwerk-source.xlsx` (verified
  by SHA-256) can be processed. No arbitrary spreadsheets accepted.
- **Slug allowlist on regenerate** — only the seed container can have its
  `seller.md` rewritten by visitors. Demo-* uploads are immutable once
  generated.
- **Path traversal** — three layers: router slug regex, `realpath`
  containment in ContainerReader, and `sanitizeFilename` on file routes.
- **Prompt-injection patterns** — common bypass attempts (`ignore previous`,
  `system prompt`, etc.) are filtered on both search query and regenerate
  blurb before reaching Claude.
- **CSP** — strict; only specific CDNs allowed for scripts (no
  `unsafe-eval`).

## Contributing

Issues and pull requests welcome. The format spec lives in a separate repo
([Miransweb/webvooragents-spec](https://github.com/Miransweb/webvooragents-spec));
discussion of the format itself belongs there. Discussion of *this
implementation* belongs here.

## Acknowledgements

Photos in the seed container are from [Pexels](https://pexels.com)
contributors under the Pexels licence. Demo content (Houtwerk Amsterdam) is
fictional.
