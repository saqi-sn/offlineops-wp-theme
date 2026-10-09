# Handoff — About & Contact pages (Hirbod theme)

Build the **درباره هیربد** (About) and **تماس با ما** (Contact) pages for a
Persian, RTL WooCommerce furniture store.

---

## Start here

**The header menu already links to both pages, but neither exists.** Those
links currently 404. Confirmed via the REST API — the only pages are
`shop`, `cart`, `checkout`, `my-account`, `login-signup`.

So this is not "add pages to the menu"; it is "create the pages the menu
already promises". Match the existing slugs the menu points at, or update
the menu to match what you create — check **Appearance → Menus** first.

**Before you judge anything visually:** a plugin is currently stripping
`theme.json` out of the front end, so the whole site renders unstyled (Times
New Roman, no tokens). Full detail in `HANDOFF-design-fixes.md`. In short:
Admin and Site Enhancements → "disable frontend block styles" deregisters
`global-styles`. Turn it off, or you will be designing against a broken
baseline.

## Environment

- **LocalWP site `hirbod`** → `hirbod.local`. Theme at
  `wp-content/themes/hirbod`, which is the git repo.
- **WP-CLI does not work here** (no `mysqli` in system PHP). Work from files,
  verify in a browser.
- Content is **Persian, RTL**. Font is IRANYekanX Pro, already wired up.

---

## Use what exists — do not reinvent

### Contact details already live in Store Settings

`inc/options-page.php` already stores phone, email, address, Instagram,
Telegram, WhatsApp, LinkedIn. Read them with `hirbod_option( 'phone' )` etc.,
or via `hirbod_slides()`-style helpers in that file.

**The contact page must read these, not hardcode anything.** The client edits
them in one place and the footer already does exactly this — see
`patterns/footer-contact.php` and `patterns/footer-social.php` for the
pattern to copy. If you hardcode a phone number, the client will change it in
Store Settings and wonder why the contact page disagrees.

### Patterns and blocks available

| Thing | Where |
|---|---|
| `hirbod/section-features` | Three reassurance columns |
| `hirbod/section-cta` | Full-width band in the brand colour |
| `hirbod/section-categories` | Circular category tiles |
| `hirbod/category-tiles` | Dynamic block, skips empty categories |
| `hirbod/footer-contact` / `-social` | Dynamic, read Store Settings, `Inserter: no` |

New section patterns go in `patterns/` with
`Categories: hirbod-sections` and `templateLock: contentOnly`, so the client
can edit words and images but cannot dismantle the layout.

### Design language

Tokens only — never hardcode colour, size or spacing. Use
`var(--wp--preset--color--primary)`, `var(--wp--preset--font-size--2xl)`,
`var(--wp--preset--spacing--60)`, `var(--wp--custom--radius--lg)`.

Established patterns to stay consistent with:
- Section headings are **start-aligned** with a muted subtitle beneath, not
  centred.
- Cards: `--wp--custom--radius--lg`, `--wp--preset--shadow--sm`, white on the
  `surface` background.
- Scroll reveal: add `hb-reveal` as a **className** on the element. Put it on
  a column or group, **not** on a bare heading — a heading fading in beside
  its already-visible paragraph reads as a rendering fault. Siblings inside
  `.wp-block-columns` stagger automatically.

---

## Conventions that matter here

- **Logical properties only** (`padding-inline`, `inset-inline-start`).
  Physical ones break under RTL.
- **Never set `letter-spacing` on Persian text** — it is a connected script
  and tracking severs the joins between letters.
- Wrap all motion in `prefers-reduced-motion`.
- Persian copy throughout, including alt text and `aria-label`s.
- **Adding a file to `patterns/` does nothing until `Version:` in `style.css`
  changes** — WordPress caches the pattern file list against the theme
  version. It fails silently. Bump the version.

---

## The contact form

**No form plugin is installed, by design** — the architecture avoids
dependencies the client inherits. You have two options:

1. **Fluent Forms (free)** — fastest, well-maintained, no upsell nagging in
   the admin. Has a Persian translation. Recommended if the client needs to
   edit fields themselves.
2. **Hand-rolled form** — consistent with how the options page and swatches
   were done (no plugin, no licence). More work, and you must handle nonces,
   sanitisation, validation and spam.

Either way: **SMTP is not configured yet.** Locally, LocalWP's Mailpit
catches all outgoing mail so you can test without sending anything. On the
server, mail will silently fail or land in spam until FluentSMTP (or similar)
is set up. Do not report the form as working based on a local test alone.

Use `woo-classic.css`'s form styling as reference so the contact form matches
checkout: pill inputs, `--wp--custom--radius--pill`, tokenised borders.

---

## Suggested shape

Nothing here is decided — check with the user.

**About (درباره هیربد):** hero or banner, the story, a craftsmanship/
materials section, reuse `hirbod/section-features`, close with
`hirbod/section-cta` pointing at the shop.

**Contact (تماس با ما):** contact details from Store Settings, the form, a
map if the client wants one (Iranian sites commonly use Neshan rather than
Google Maps, which is unreliable from inside Iran), and opening hours.

A **page template is only needed if the layout differs from `page.html`**.
`templates/page-my-account.html` is the example of how to add one — note it
uses a plain `alignwide` post-content, *not* a constrained layout, because
`main` already applies the global padding and doing both insets the content
twice.

## Ask the user before building

- Real copy, or placeholder for now?
- Does the contact page need a map? Which provider?
- Should About use real photography? Current product images are generated
  placeholders and read as such.
