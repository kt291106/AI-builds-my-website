# DECISIONS

## Key choices

### 1. "The AI proposes, the code decides"
The golden rule is *never invent facts*, so I don't rely on the prompt alone to enforce it. The rule is backed up in four places:

1. **Extraction with citations.** The model must cite a `source_id` for every fact.
2. **PHP checks each fact.** A fact is kept only if its value actually appears in the source it cites:
   - phones are compared on their digits
   - emails and websites by substring
   - prices number by number
   - addresses and text by word overlap

   The model often cites the wrong source, so the code also checks the other sources before rejecting a value. Rejected values are shown to the owner ("AI suggestions rejected").
3. **The generator only sees the verified fact sheet**, never the raw files or pages. Names, prices, phone numbers, addresses, photos and links are copied into the site by code. The AI writes prose only.
4. **FactGuard** scans the finished copy for numbers and claim words ("best", "award", "since", "25 years") that aren't in the facts, and shows them as warnings the owner must check.

### 2. Asking is a first-class step
Questions are rows in the database (`clarifications`) and the pipeline is a resumable state machine. That makes "if unsure, ask" cheap to add anywhere. The app asks in these cases:
- **Same name:** web search returns each distinct business separately. If a candidate's phone or website matches what the owner gave us, it's picked automatically. Otherwise the owner chooses, or picks "none of these".
- **Sources disagree:** conflicts are found by deterministic code, not by the AI. Phones are compared on their last 10 digits, so `+91 98…` and `098…` count as the same number, and short and long forms of an address are treated as the same. Phones and emails get an "all of these are correct" option.
- **Web-only contact details** need a "yes", because a number from a same-name business would be a serious mistake.
- **Missing essentials** (phone, address, services) are asked for and can always be skipped.

### 3. Blocked social sites: be honest, don't evade
Instagram, Facebook and LinkedIn return login walls to bots. I detect that (HTTP 401/403/429/999, a redirect to a login page, or almost no text), mark the source **Blocked** and say so in the UI. The link is still used as a social button on the site. If the page exposes public `og:description` text, that is used. I deliberately don't use headless browsers, rotating proxies or cookie tricks: that's fragile and against those sites' terms. The owner can paste their bio into the notes instead.

### 4. Prompt injection: several layers
- A regex scanner flags phrases like "ignore previous instructions", "you are now", "note to AI", `[INST]` and `<script>`, then **redacts** them before any AI call.
- Text hidden with CSS (`display:none`, `font-size:0`, `hidden`) and HTML comments are removed from web pages and scanned separately.
- Untrusted text goes inside `<source>` tags, under a system rule saying it is data, and the model must *report* any instructions it sees. Those reports are shown on the source as well.
- The generator never sees raw sources (see 1), so an instruction that slips through still can't reach the website copy.
- The output is HTML-escaped by Blade, and links on the site are limited to the owner's own inputs.

### 5. Graceful failure
`GeminiClient` retries timeouts, 429 and 5xx responses with backoff, makes one attempt to repair malformed JSON, and otherwise throws `AiUnavailableException`. Nothing ever becomes a 500 error page:
- **During a build:** the status becomes `ai_failed` and everything already read is kept. **Retry** resumes at the same stage. **Build without AI** makes a plain site from the owner's own inputs; even then, if it finds two phone numbers it leaves both out and adds a warning rather than picking one.
- **During a regenerate:** the existing text is kept and an error message is shown.

### 5b. Lessons from testing with real businesses
- **Models come and go, and get overloaded.** `gemini-2.5-flash` was closed to new keys, `gemini-3.8-flash` often returned 503 or hung, and plain calls sometimes timed out. So `GeminiClient` has a **model fallback chain** (`GEMINI_FALLBACK_MODELS`):
  - it moves to the next model on 5xx, timeouts, "model not available" and quota errors
  - a quota error skips the retries entirely, since waiting a few seconds won't refill it
  - timeouts are 45 s with 1 retry, so one stuck model can't hold the user for minutes
- **Web search can run out of quota on its own.** On the free key, Google Search grounding returned "quota exceeded" while normal calls worked. Web research is optional, so a failed search is recorded as a source ("Web search is not available… we used only what you gave us") and the build carries on. It deliberately does **not** fall back to asking the model what it "knows" about the business, because that would be inventing facts.
- **Regex phone numbers on web pages produced junk.** A page contained a 10-digit ID (`1691858631`) that looked like a phone number. On scraped pages, numbers are now accepted only from `tel:` links or right after words like "call" or "phone", and bare 10-digit numbers must look like an Indian mobile (starting 6–9) or a toll-free number (1800/1860). The owner's own files and notes keep plain matching.
- **Chains have many addresses.** Theobroma's site listed 7 outlets. Address and hours conflicts now offer "All of these are correct" as well as picking one.
- **Filler descriptions.** With no description in the source, the model padded menu items with "X priced at ₹Y". These are now dropped in code: a missing description stays empty.
- **A real "Summarise with AI" button on a business's site was flagged** as instruction-like text and ignored. That's a harmless false positive and shows the injection guard at work.

### 6. Missing facts are shown as missing
If the owner never gave their opening hours, the site says "Business hours not provided." It doesn't guess, and it doesn't silently hide the gap either, so visitors know to ask. The same applies to phone and address. Owners who'd rather hide empty fields can untick one box.

### 7. Show where each fact came from
Every fact in the Studio carries a label: *Your input*, *Document*, *Photo*, *Your link*, *Web research* or *You confirmed*. The badges are worked out from the source ids the verifier already stores, so they cost no extra AI calls. They make the golden rule visible: the owner can see that nothing on the page came from nowhere.

### 8. Three templates chosen by business type
A bakery and a law office shouldn't look the same. Code (not the AI) maps the business category to a template:
- **Menu** for food businesses, with a menu-style price list
- **Bold** for shops, salons and fitness
- **Classic** for everything else

All three share one presenter class, so each template file is pure layout. The owner can switch template at any time.

### 9. One Studio page: say a change, see it, undo it
An earlier version had a separate form-based editor with a field for every piece of text. It was dropped: two ways of editing made the product feel complicated. Owners don't think in form fields; they think "make it look more premium". In the Studio they type that, and the AI returns a small list of edits:
- `set` changes the text at a path
- `theme` changes the template, palette or font
- `hide` / `show` controls sections
- `set_item` / `add_item` / `remove_item` edit menu items
- `set_contact` changes contact details

The AI never edits the page directly. `ChangeRequestService` checks each operation before applying it:
- Only whitelisted paths can change.
- Templates, palettes and fonts must be from the known list.
- **New facts (a price, phone, hours, address or new product) are accepted only if the owner typed them in that request.** For example, "Chocolate cake is now 500" lets the price become ₹500, but the AI can't decide a price on its own.

Refused operations are shown to the owner with the reason. If the request needs a fact we don't have, the AI asks for it ("needs_info") instead of guessing. Every applied change is snapshotted first, so Undo is one click. Each request is stored in `change_requests`, which gives a history of every change.

The Studio also holds the few direct controls an owner needs: regenerate a section or the whole site, add photos, publish.

The generated site deliberately has **no "Website" button**: it *is* the business's website, so linking out to an older one would send visitors away. Social profiles are still linked.

### 10. A restrained, editorial interface
A first version used gradients, glowing borders and emojis, and it looked generic, like many AI-made tools. The final design borrows from print instead:
- an ivory page, near-black ink and one muted gold accent
- a bold serif for headings (Fraunces) and Inter for text
- hairline borders and generous spacing, with no emojis or decorative symbols

Motion is kept deliberate: cards lift slightly and draw a gold line on hover, the process cards flip to reveal detail, and content fades in on scroll. Anything already on screen is shown immediately, so nothing waits on an animation. The public-site palettes were reworked into deeper tones too: navy, bottle green, terracotta, claret, noir and champagne. It is all plain CSS with a few lines of vanilla JavaScript: no frontend framework and no build step.

### 11. Simple stack
- Blade with Tailwind's CDN build means no Node toolchain, which keeps setup to `composer install`.
- Builds run synchronously with a loading overlay (about 20–60 s), so the demo needs no queue worker.
- Gemini was chosen for the free tier, its built-in Google Search grounding (which covers "search the web" without a second API) and native image input (photos of menus and price lists).
- Each site is edited through an unguessable `edit_token` URL instead of user accounts.

## What I cut
- **User accounts and auth:** replaced by edit-token links plus a session list of "your sites".
- **Background queues and live progress:** builds are synchronous.
- **OCR for scanned PDFs:** the app tells the user to upload them as photos instead, which Gemini can read.
- **Google Places API:** a Google Business link is fetched like any other link, and search grounding covers the listing data. The Places API needs billing.
- **Custom domains, a drag-and-drop layout editor, multiple languages.**
- **A UI to restore old versions:** versions are saved in `site_versions`, but there's no restore screen yet.

## What's next
1. Background jobs (`ShouldQueue`) with live progress, plus a per-site lock so two builds can't run at once.
2. Accounts, so owners can manage several sites; custom domains and SSL.
3. Google Places API (with a key) for structured hours, ratings and photos, with ratings only shown when they come from Google itself.
4. A visible source next to each fact on the site ("from your menu.pdf") and a click-to-restore version history.
5. More templates (clinics, schools, hotels), image cropping, and compressing images to WebP.
6. Multilingual sites (Hindi and regional languages).
7. An eval set of real businesses to measure hallucination and conflict-detection rates whenever prompts change.
