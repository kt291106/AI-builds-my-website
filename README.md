# AI Builds My Website

A Laravel app that turns whatever a business owner has (name and city, social links, a Google Business listing, PDFs, price lists, photos) into a website that's ready to publish. It **never invents facts**. Each fact has to be found in a source. If the sources disagree, or something important is missing, the app asks the owner.

## Features

- **Inputs:** business name, city, website and social links, a Google Business link, up to 10 files (PDF, DOCX, XLSX, CSV, TXT, JPG, PNG, WebP), and free-text notes.
- **Reading:** text is pulled from PDF/DOCX/XLSX/CSV. For web pages it reads the title, meta tags, schema.org JSON-LD, `tel:`/`mailto:` links and the visible text. Photos go to Gemini's vision model, which can read menus and signboards.
- **Web search:** uses Gemini with Google Search grounding. Each business it finds is stored as its own source, along with the web pages it used.
- **Verified facts:** the AI suggests facts and cites a source for each. PHP code then checks that every value really appears in the source it cites. Values it can't find are rejected and listed in the Studio.
- **Asks instead of guessing:**
  - when several businesses share the name, the owner picks which one is theirs
  - when sources disagree (two phone numbers, two prices), the owner picks one or types the right value
  - contact details found only on the web need the owner's confirmation
  - essentials that are missing (phone, address, services) are asked for, and can be skipped
- **Fact guard:** generated text is scanned for numbers and claims ("best", "award", "25 years"…) that don't appear in the facts. Any it finds show under "Please check" in the Studio.
- **Missing facts are stated, not invented:** the site says "Business hours not provided." (and the same for phone and address) instead of guessing. The owner can turn this off.
- **Where each fact came from:** in the Studio, every fact carries a badge — *Your input*, *Document*, *Photo*, *Your link*, *Web research* or *You confirmed* — with the source file or page on hover.
- **3 templates, picked by business type:**
  - **Menu** for bakeries, restaurants and cafés, with a menu-style price list
  - **Bold** for shops, salons and fitness, with big photos
  - **Classic** for services and offices

  The owner can switch template, palette and font at any time.
- **Studio (one page to finish the site):** the live preview sits beside a chat box where you describe changes in plain words ("switch to the Bold template in gold", "shorter headline", "we're open 9am–9pm daily"). The same page lets you regenerate any section (or the whole site) with AI, add photos, see where every fact came from, and publish.
- **How changes are checked:** the live preview sits beside a chat box where you describe changes in plain words ("switch to the Bold template in gold", "shorter headline", "we're open 9am–9pm daily").
  - The AI turns your request into a short list of edits, and the code applies only the allowed ones.
  - New prices, phone numbers, hours and addresses are accepted **only if you typed them**. Anything else is refused, and the reply tells you why.
  - You can switch the preview between desktop, tablet and mobile, and undo any change with one click.
- **Dashboard:** live thumbnails of every site you've built, with its status, sources read, questions asked and template.
- **Interface:** an editorial design with an ivory background, near-black ink and a single muted gold accent; bold serif headings (Fraunces) with clean sans-serif text (Inter); hairline borders and no emojis. Interactions are restrained: cards lift slightly and draw a gold line on hover, the "How it works" cards flip to reveal detail, and content fades in as you scroll. Published sites use six refined palettes (navy, bottle green, terracotta, claret, noir, champagne). All motion is turned off for users who prefer reduced motion.
- **Publish:** one click makes the site public at `/sites/{slug}` (e.g. `/sites/abc-bakery-mumbai`). You can unpublish too.
- **Resilience:**
  - AI calls are retried with backoff
  - if the AI is down, all inputs are kept and you can **Retry**, which resumes the pipeline where it stopped, or **Build without AI**, which makes a basic site from your own inputs
  - if regenerating a section fails, the current text is kept
- **Security:**
  - prompt-injection detection and redaction in files and pages, including text hidden with CSS
  - untrusted text goes to the AI only inside delimited "data" blocks
  - the generator only ever sees the verified fact sheet
  - all output is HTML-escaped
  - links on the site come only from links the owner gave
  - SSRF guard on fetched URLs, and rate limits on AI-heavy routes

## Tech

Laravel 13 · PHP 8.3 · MySQL 8 · Blade + Tailwind (CDN, so no Node build) · Google Gemini (free tier; `gemini-3.8-flash` with automatic fallback to the lite models) · `smalot/pdfparser`

> **Free-tier note:** if Google Search grounding has no quota on your key, the build still works from your own links, files and notes. The Sources panel says web research was unavailable. If builds feel slow, set `GEMINI_MODEL=gemini-3.5-flash-lite` in `.env`.

## Setup

Requirements: PHP 8.2+ with the `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `curl` and `openssl` extensions, Composer, and MySQL 8 (or MariaDB 10.6+).

```bash
git clone <this repo> ai-website-builder && cd ai-website-builder
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

1. Create a database: `CREATE DATABASE ai_website_builder CHARACTER SET utf8mb4;`
2. In `.env`, set `DB_*` and `GEMINI_API_KEY` (free key from https://aistudio.google.com/apikey).
3. Run:

```bash
php artisan migrate
php artisan serve
```

Open http://localhost:8000.

> API keys go only in `.env`, which is git-ignored. `.env.example` holds placeholders only.

### Tests

```bash
php artisan test
```

The feature tests fake the Gemini API. They cover same-name disambiguation, conflicting phone numbers, rejection of invented facts, prompt-injection redaction, an AI outage with the fallback builder, publishing, and a failed section regenerate.

## How it works

```
 inputs ─▶ SourceIngestor ─▶ WebSearcher ─▶ FactExtractor ─▶ FactResolver ─▶ SiteGenerator ─▶ Studio ─▶ publish
          (no AI: files,    (Gemini +       (AI proposes,    (conflicts &     (AI writes prose
           links, injection  Google Search;  PHP verifies     questions →      from facts only;
           scan, SSRF guard) same-name Qs)   every value)     final facts)     FactGuard warns)
```

`BuildPipeline` is a resumable state machine (`new → ingested → searched → extracted → generated`). It pauses whenever the owner has to answer something, and if the AI fails it stops without losing anything.

| Path | What |
|---|---|
| `app/Services/Ingest/*` | File extraction, link fetching (blocked/login-wall detection, hidden text), injection scanner |
| `app/Services/Build/WebSearcher.php` | Web search, same-name candidates, automatic match on phone or website |
| `app/Services/Build/FactExtractor.php` | AI fact extraction and the PHP checks against each source |
| `app/Services/Build/FactResolver.php` | Questions (conflict/confirm/missing) and the final fact sheet |
| `app/Services/Build/SiteGenerator.php` | Site copy; names, prices and contacts are filled in by code |
| `app/Services/Build/FactGuard.php` | Flags numbers and claims that aren't in the facts |
| `app/Services/Build/ChangeRequestService.php` | Live Studio: turns plain-language requests into whitelisted edits, blocks invented facts, handles undo |
| `app/Services/Ai/GeminiClient.php` | Retries, timeouts, JSON repair, `AiUnavailableException` |
| `app/Support/SitePresenter.php` | Picks the template by category and prepares data for the public site |
| `app/Support/FactProvenance.php` | Works out where each fact came from, for the Studio labels |
| `resources/views/site/templates/*` | The three public templates (classic, bold, menu) |

## Database

- `sites`: inputs, pipeline stage and status, raw and resolved facts, content JSON, warnings, slug, edit token
- `sources`: every file, link and search result, with its status (`ok`/`blocked`/`failed`/`excluded`), extracted text and injection flags
- `clarifications`: questions to the owner and their answers
- `site_versions`: snapshots of the content before each regenerate or edit
- `change_requests`: Studio requests, with the edits applied, the edits refused (and why), and their status (`applied`/`failed`/`undone`)

## Implementation guide

A complete walkthrough (workflow, tools, setup from scratch, where data is stored, database design, how data is saved, fetched and sent, AI calls, security, design and testing) is in [`docs/AI-Builds-My-Website-Implementation-Guide.pdf`](docs/AI-Builds-My-Website-Implementation-Guide.pdf).
