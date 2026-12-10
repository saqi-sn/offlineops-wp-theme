# OfflineOps — WooCommerce block theme

A reusable Persian, RTL-first block theme for WooCommerce stores. Design tokens are code; client-facing
settings are managed in an admin page. Use the Site Editor for layout changes,
and Store Settings for the content that drives the theme's dynamic sections.

## Layout

| Path | Role |
|---|---|
| `theme.json` | Design tokens — colour, type scale, spacing, layout widths |
| `templates/` | Block templates, including the WooCommerce overrides |
| `parts/` | Header and footer block-editor previews; PHP renderers in `inc/site-chrome.php` |
| `patterns/` | Curated, lockable sections the client composes pages from |
| `inc/options-page.php` | "Store Settings" admin page (WP Settings API, no plugin) |
| `inc/css-variables.php` | Pipes those settings into CSS custom properties |
| `assets/` | Motion and the few components blocks don't cover |

## Storefront editing

- Edit the seeded homepage under **Pages → صفحه اصلی** in Gutenberg. The **Storefront Home** template supplies the header, footer, and full-width content area; the sections are in the Page itself. **Store Settings → Home** controls the dynamic sections. Under **Home → Category slider**, check the product categories to show, or turn the slider off without clearing your selection. On existing sites the original automatic selection remains until you save the checklist. Product counts are off by default, and the desktop slider shows five tiles at once. Until a storefront Home page is configured, the theme's **Front Page** template still serves as the fallback.
- Configure the PHP header and footer in **Store Settings → General**. Choose separate classic menus from **Appearance → Menus**, or keep the default Shop, About, and Contact links. Under **General → Brand**, set a shared storefront border radius in pixels, use `0` for square corners, or leave it blank to keep each component’s original shape. Category slider tiles always stay circular. Any previously saved Header or Footer template part is retained in WordPress, but the storefront now renders the PHP version.
- Enter the address, phone, and email once in **Store Settings → Contact** for both the footer and the Contact page. To show eNAMAD, enable it under **General → eNAMAD** and enter the issued HTTPS verification URL. Badge and official script URLs are optional; the script is deferred. Do not paste embed HTML.
- **Tools → OfflineOps demo data → Create pages only** creates missing Home, About, and Contact pages without seeding products or media. It also sets Home as the static front page if none is configured. **Seed demo products + homepage** sets up the same Home page along with the demo catalogue. Neither action overwrites an existing static homepage or its content.

## Product cards

The theme's WooCommerce collections render product cards in PHP (`inc/product-cards.php`) while keeping WooCommerce's collection queries, filters and pagination. Homepage category rows show up to 12 products each. In **Store Settings → Home → Homepage product rows** (ردیف‌های محصولات صفحه اصلی), choose the category, title, and subtitle for each of the seven slots, including the first two. Choose the hide option to remove a row. This is separate from the category slider and automatic sale row. If a custom Home layout has static Product Collection blocks copied from an old pattern, replace those rows with the **ردیف‌های محصولات صفحه اصلی** block. In **Store Settings → General → Product Card**, category links, ratings and variation colour swatches are independent opt-ins. These settings do not change the product summary, and WooCommerce still calculates the correct prices for variable products.

Product detail pages use `single-product.php` and WooCommerce’s native product hooks, not the Site Editor. The photo gallery keeps WooCommerce’s zoom and lightbox, with up to four thumbnails per page. The WooCommerce-assigned Cart page uses `templates/page-cart.php` and the native classic cart form, regardless of the page slug or saved Cart blocks. Checkout is unchanged.

The header uses OfflineOps’ lightweight cart drawer by default. To restore WooCommerce’s mini-cart, set `define( 'OFFLINEOPS_LIGHT_CART', false );` in `wp-config.php`. If you use full-page caching, bypass it for logged-in visitors and requests with WooCommerce cart/session cookies: the drawer renders each shopper’s cart in the page HTML. Purge cached pages after switching drawers.

The homepage skips WooCommerce’s legacy template stylesheets but keeps block styles and AJAX add-to-cart. If a custom homepage needs the legacy styles (for example, for a WooCommerce shortcode), return `true` from the `offlineops_is_shop_context` filter on that page.

## How the colour system works

`theme.json` declares the palette, and WordPress generates
`--wp--preset--color--*` from it. `inc/css-variables.php` redefines the two
client-controlled entries at `:root`, so a colour change in Store Settings
propagates everywhere the token is used — front end and editor — with no
theme.json edit. `primary-dark` is derived from `primary`, and the text colour
on brand surfaces is picked by WCAG luminance rather than assumed white.

## Storefront fonts

Install or upload a font in **Appearance → Fonts** (or **Manage fonts** in the Site Editor on older WordPress versions). Then go to **Appearance → Editor → Styles → Typography → Text**, select the font family, and save. Headings and blocks with an explicit font setting keep that choice until you change or reset it. Reset the global text font to return to the bundled IRANYekanX default.

Choose a font with Persian glyphs and the weights you need. Unlike IRANYekanX FaNum, some fonts display Latin digits as Latin, including in WooCommerce price filters.

## Local development

LocalWP site `hirbod` → `http://localhost:10023/` in localhost routing mode. PHP 8.2.29, MySQL 8.0.35, nginx.
Outgoing mail is caught by LocalWP's Mailpit, so WooCommerce order emails can
be inspected without configuring SMTP.

## Updates and releases

Install version `0.16.0` once in the existing `wp-content/themes/offlineops` folder. On a site using OfflineOps (or its child theme), open **Appearance → Themes** (or **Network Admin → Themes**) and click **Check for OfflineOps updates**. If a newer release is available, click WordPress’s **Update now** link. Only the check button looks for releases on GitHub. WordPress can reuse the last successful result without checking GitHub again, and OfflineOps never installs an update automatically. No GitHub token or updater plugin is needed on the site. Updates replace the theme files, so keep site-specific code in a child theme and back up before updating. Do not run the updater on a Git checkout you want to keep.

Stable release versions use `MAJOR.MINOR.PATCH` in `style.css`: bump PATCH for fixes, MINOR for new features, and MAJOR for breaking changes. `style.css` also drives the theme’s asset cache version. Put the version bump in the release commit, then tag it `vMAJOR.MINOR.PATCH` (for example, `v0.16.0`) and push that tag. The GitHub Actions release workflow checks that the version matches and publishes **OfflineOps MAJOR.MINOR.PATCH** with the `offlineops-MAJOR.MINOR.PATCH.zip` asset. The ZIP contains a single `offlineops/` folder. Do not replace an already published version or use GitHub’s automatic source-code ZIP as the update package.

## Conventions

- CSS uses logical properties (`padding-inline`, `margin-block`) so the layout
  flips correctly under RTL.
- Content is visible by default. `reveal.js` only animates below-the-fold elements when `IntersectionObserver` is available and reduced motion is off.
- Slider and horizontal row assets load when the corresponding blocks render. Keep shared styles cacheable in `assets/css/app.css`.
- Adding an options field means editing the array in `offlineops_fields()` only; the form, defaults and sanitizer are all generated from it.

## Release checks

- **Accessibility:** On Home, Shop, Product, Search, Cart and Checkout, test keyboard-only navigation, visible focus, and skip links. Open and dismiss the mobile menu, product search, and cart drawer; check that focus returns to the opener. Verify that search landmarks have distinct names, and check Persian/RTL reflow at 400% zoom and with reduced motion enabled.
- **Storefront:** On a narrow viewport, verify slider navigation, responsive image selection and row scrolling. Test add-to-cart from the catalog, a product page and a custom landing page with a product collection, then test cart quantity changes and checkout. For a custom page that needs classic WooCommerce assets, use the `offlineops_is_shop_context` filter rather than enabling the assets globally.
- **Font licensing:** The bundled IRANYekanX FaNum variable font was licensed for this project. A theme ZIP includes it; verify redistribution and additional-store rights before shipping the ZIP to other sites. The theme's GPL header does not establish those font rights.
