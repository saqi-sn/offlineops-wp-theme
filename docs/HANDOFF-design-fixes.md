# Handoff — design fixes (Hirbod theme)

A Persian, RTL WooCommerce block theme for a furniture store, built to be
handed to a client. You are picking up mid-build.

---

## ⚠️ Read this first — the site is currently unstyled

**A plugin is stripping `theme.json` out of the front end.** Fix this before
judging anything visual, or you will chase layout bugs that do not exist.

Plugin: **Admin and Site Enhancements (ASE)** → its "Disable Gutenberg /
disable frontend block styles" option. In
`plugins/admin-site-enhancements/classes/class-disable-gutenberg.php` it runs:

```php
foreach ( $wp_styles->queue as $handle ) {
    if ( false !== strpos( $handle, 'wp-block' ) ) { wp_dequeue_style( $handle ); wp_deregister_style( $handle ); }
}
wp_dequeue_style( 'core-block-supports' );
wp_dequeue_style( 'global-styles' );   // theme.json
wp_deregister_style( 'global-styles' );
wp_dequeue_style( 'wp-block-library' );
```

That removes theme.json's generated CSS, core block-supports, and every block
stylesheet. Confirmed symptoms: `#global-styles-inline-css` absent from the
page, `--wp--preset--font-family--sans` and
`--wp--style--global--content-size` unset, `body` rendering in Times New Roman.

**Action:** turn that ASE option off. It is fundamentally incompatible with a
block theme — this theme's entire design system is theme.json. If the client
wants the performance win, the correct lever is per-block style loading, not
deregistering global styles.

Once it is off, re-check every visual complaint before acting on it. Several
may simply disappear.

---

## Environment

- **LocalWP site `hirbod`** → `hirbod.local`, PHP 8.2.29, MySQL 8, nginx.
- Theme at `wp-content/themes/hirbod` — **this is the git repo**. WordPress
  core, plugins, uploads and the DB are intentionally not versioned.
- **WP-CLI does not work here.** System PHP has no `mysqli`; LocalWP's PHP is
  Debian-built and will not run outside its own shell. Work from files and
  verify in the browser. A `~/.local/bin/wp-local` wrapper exists but only
  reads reliably — do not depend on it.
- `WP_DEBUG` / `WP_DEBUG_LOG` are on in `wp-config.php` (dev only — remove
  before launch). Log at `wp-content/debug.log`.
- Plugins: WooCommerce 11.2, Persian WooCommerce 10.0.5, ASE, The SEO
  Framework, Hoopi (login — was disabled, may be back).

## Architecture

| Path | Role |
|---|---|
| `theme.json` | **The design system.** Colour, fluid type scale, spacing, layout widths. Change tokens here, not in CSS. |
| `templates/` | Block templates incl. the Woo overrides and `page-my-account.html` |
| `parts/` | header, footer |
| `patterns/` | Section patterns, `templateLock: contentOnly` so the client cannot break them |
| `inc/options-page.php` | "Store Settings" admin page — WP Settings API, no plugin, no licence |
| `inc/css-variables.php` | Pipes those settings into CSS custom properties |
| `inc/blocks.php` | Dynamic blocks: `hirbod/slider`, `hirbod/category-tiles` |
| `inc/shop-behaviour.php` | Price display, checkout fields, cart drawer |
| `inc/variation-swatches.php` | Colour/label swatches, no plugin |
| `assets/css/app.css` | What theme.json cannot express (motion, components) |
| `assets/css/woo-classic.css` | Account/cart/checkout — PHP templates theme.json never reaches |

Client-editable values live in **Store Settings**, never hardcoded. The Site
Editor is a developer tool here and is deliberately not part of the client's
workflow.

## Conventions

- **Logical properties everywhere** (`padding-inline`, `inset-inline-start`).
  Physical ones break under RTL.
- **No letter-spacing on Persian text.** It is a connected script; tracking
  severs the joins between letters. This was a real defect early on.
- Body line-height 1.85, headings 1.45 — Persian ascenders and diacritics
  collide at Latin leading.
- All motion wrapped in `prefers-reduced-motion`; `reveal.js` reveals
  everything if `IntersectionObserver` is missing, so content is never hidden
  by a script failure.
- Font is **IRANYekanX Pro**, proprietary, licensed for this project and
  committed to the repo. **Keep the repo private.**

---

## Traps that cost real time here

Six of these bit during the build. Expect more of the same shape.

**1. Woo's float + percentage widths inside a CSS grid.** Hit three times.
Woo sizes `.woocommerce-MyAccount-navigation` at `width: 30%`,
`.form-row-first/-last` at `47%`. Inside a grid track those resolve against
*the track*, so a 239px column produced a 113px field. Always clear
`float`/`width` on Woo elements you place in a grid.

**2. The theme pattern cache is keyed to the theme version.** Add a file to
`patterns/` and it will not appear until `Version:` in `style.css` changes.
Fails silently, no error. (The seeder now also clears the transient.)

**3. `has_block()` does not see templates.** It inspects the current post's
content. A block living in `front-page.html` will never match, so an enqueue
behind it never fires — the block renders and does nothing. Enqueue from the
render callback instead.

**4. Field order must be set on `woocommerce_billing_fields`, not
`woocommerce_checkout_fields`.** `WC_Checkout` runs a `uasort` over priority
*immediately after* the checkout filter, discarding both key order and any
priority you set there. `WC_Countries::get_address_fields()` is where it
actually sorts.

**5. Woo caps the shop pages at 1000px**
(`.woocommerce-checkout main .woocommerce` et al in
`woocommerce-blocktheme-rtl.css`). Inside a 1240px column that reads as the
page being off-centre when only its contents are. Already overridden.

**6. Woo's filter blocks are not self-closing.** Each needs a wrapper div, a
header group and an inner display block, and they declare
`ancestor: woocommerce/product-filters`. Written self-closing they register
and emit nothing.

**RTL specifically:** anything touching `offsetLeft`, `scrollLeft`, `float`,
percentage widths, or `transform` rotation needs checking in RTL. Under RTL
the first flex item sits at the right and `scrollLeft` starts at 0 and runs
*negative* — absolute scroll targets compute to 0 and nothing moves. Scroll by
a measured delta instead.

---

## Open issues

1. **Global styles stripped by ASE** — above. Blocks everything else.
2. **Category filters render but are hidden.** Woo adds
   `wc-block-product-filter--hidden` when a filter has nothing to offer, and
   those counts come from `wc_product_attributes_lookup` /
   `wc_product_meta_lookup`. The seeder created products programmatically, so
   those tables were never populated. Fix: **Tools → Hirbod demo data →
   "Rebuild Woo lookup tables"**. Added but *not yet verified*.
3. **23× HTTP 404 on the home page.** Not identified — they fall outside the
   browser's request buffer. Likely a missing asset.
4. **Checkout card layout never seen with a populated cart at desktop width**
   by me; reasoned from markup and measured, not eyeballed.
5. **GitHub push does not work.** None of the seven SSH keys on the machine
   authenticate against the account. Repo is local-only; all work is committed.
6. **Menu links to pages that do not exist** — "درباره هیربد" and "تماس با ما".
   See the other handoff.

## Before launch

- Delete `wp-content/mu-plugins/hirbod-seed-demo.php` (dev only, outside the repo).
- Turn off `WP_DEBUG` / `WP_DEBUG_LOG` / `SCRIPT_DEBUG` in `wp-config.php`.
- Empty the test cart and remove demo products.
- Confirm the IRANYekanX licence covers the production domain — Iranian
  foundries often license per-domain.
