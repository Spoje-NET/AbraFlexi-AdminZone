# VendorZone (AdminZone) design system

## System
Hallmark, genre modern-minimal, brand theme shared with AbraFlexi ClientZone (deep plum paper, one solid pink accent). Dark is default, `data-theme="light"` switches.
App screens: tables and ruled ledger rows, no card grids, no hero.

## Tokens
`src/css/tokens.css` is the only place colours and faces are named (copied from ClientZone; change both together).
- paper / paper-2 / paper-3, ink / ink-2 / muted, rule, accent / accent-ink, focus, warn / error / success
- Sora 400 and 600
- spacing `--space-3xs..4xl`, radius 8px, container 1200px, header 72px, control 44px

## Controls
Primary: solid accent, one per decision. Secondary: hairline outline. Fields: 1px `--color-muted` edge, 2px focus ring.
No gradients on controls or text, no eyebrows, no tracked capitals, no arrows after labels.

## Motion
Colour and border transitions only. Reduced motion respected.

## Exports
`vitex.css` imports `tokens.css` and `base.css`; `default.css` is no longer linked. Bump `WebPage::ASSET_VERSION` and the two `@import` queries together.
