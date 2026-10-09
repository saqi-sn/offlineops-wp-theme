# Hirbod — WooCommerce block theme

Custom block theme for the Hirbod store. Design tokens are code; client-facing
settings are an admin page. The Site Editor is a developer tool here and is not
part of the client's workflow.

## Layout

| Path | Role |
|---|---|
| `theme.json` | Design tokens — colour, type scale, spacing, layout widths |
| `templates/` | Block templates, including the WooCommerce overrides |
| `parts/` | Header, footer, announcement bar |
| `patterns/` | Curated, lockable sections the client composes pages from |
| `inc/options-page.php` | "Store Settings" admin page (WP Settings API, no plugin) |
| `inc/css-variables.php` | Pipes those settings into CSS custom properties |
| `assets/` | Motion and the few components blocks don't cover |

## How the colour system works

`theme.json` declares the palette, and WordPress generates
`--wp--preset--color--*` from it. `inc/css-variables.php` redefines the two
client-controlled entries at `:root`, so a colour change in Store Settings
propagates everywhere the token is used — front end and editor — with no
theme.json edit. `primary-dark` is derived from `primary`, and the text colour
on brand surfaces is picked by WCAG luminance rather than assumed white.

## Local development

LocalWP site `hirbod` → `hirbod.local`. PHP 8.2.29, MySQL 8.0.35, nginx.
Outgoing mail is caught by LocalWP's Mailpit, so WooCommerce order emails can
be inspected without configuring SMTP.

## Conventions

- CSS uses logical properties (`padding-inline`, `margin-block`) so the layout
  flips correctly under RTL.
- All motion is wrapped in `prefers-reduced-motion`, and `reveal.js` reveals
  everything if `IntersectionObserver` is missing — content is never hidden by
  a script failure.
- Adding an options field means editing the array in `hirbod_fields()` only;
  the form, defaults and sanitizer are all generated from it.
