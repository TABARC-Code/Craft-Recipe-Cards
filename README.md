# Craft Recipe Cards

A WordPress plugin for people who make things and want to show their working.

It started life as my Miniature Paint Recipes plugin. Paint recipes turned out to be a rather narrow slice of a much bigger idea, so I forked it and let it grow up. Cooking, resin, metal etching, soap and candles, ceramics, woodwork, polymer clay, beads, yarn, sewing, painting. If you follow a method and end up with a thing, it fits.

The emphasis is on the recipe side. Resin and etching are closer to cooking than to knitting: measured amounts, cure times, temperatures, and a fair bit of "do not skip this step". The cards are built for that.

## What it does

- **Craft recipes** as their own post type, with a craft type, what you made, size, and yield.
- **Materials and equipment** with amounts and units (g, ml, tsp, cups, drops, mm, skeins, parts, and so on), brand, spec, colour code, optional swatch, and notes.
- **Scaling.** Readers change the yield and the amounts follow. Ratios in parts or per cent stay put, because scaling a ratio is how you ruin a pour.
- **Steps** with working time, wait or cure time, temperature, tools, techniques or stitches, and an image each.
- **Shop links per material**, marked `sponsored nofollow noopener`, with an affiliate disclosure that appears when any are used. Filter: `crc_affiliate_disclosure`.
- **Safety block** per project: warnings, protective equipment, ventilation, and your own notes.
- **Craft Safety Information page.** Created as a draft on activation. Read it, edit it, then publish it. It will not publish itself.
- Shortcodes `[craft_recipe id="123"]` and `[craft_recipe_link id="123"]`, plus three blocks.
- A print view, and HowTo structured data for search engines.
- A material library, substitutes between materials, and a personal "I own this" stash with a shopping list.
- Public submission form, held for moderation. No links are accepted from it.
- JSON export and import.

## Install

Copy the `craft-recipe-cards` folder into `wp-content/plugins/`, activate it, then go to **Craft Recipes** in the admin menu. Needs WordPress 6.0 and PHP 7.4 or newer.

## Shortcodes

| Shortcode | What you get |
|---|---|
| `[craft_recipe id="123"]` | Full card |
| `[craft_recipe_link id="123"]` | Compact card that links through, for blog posts |
| `[craft_recipe_list craft="resin"]` | Grid of recipes. Optional: `craft` (a craft type key, or `all`), `limit` (1 to 48, default 12), `columns` (1 to 4), `orderby` (`date`, `title`, `modified`), `order` (`ASC` or `DESC`), `image` (`0` hides images). Published recipes only. |
| `[craft_safety]` | A link to the safety page. It does not paste the page text in. |

## Templates

Copy `templates/card.php`, `templates/print.php` or `templates/link-card.php` into `your-theme/crc/` to override them.

## About the safety side

I am not a chemist, a solicitor, or your mother. The safety block is a prompt to say the sensible things, not a certificate. The plugin never checks quantities, never claims a mix is safe, and always points people at the manufacturer's data sheet. If you publish resin, solvents, acids, or anything that gets hot, read the data sheet and say what it says. The default page uses UK wording (999, NHS 111). Change it if you are elsewhere.

## Known limits

- Unit conversion between systems is not done. Amounts scale, they do not convert.
- Amounts are stored per recipe yield. If you change the yield later, check the amounts too.
- Not tested on multisite.

## Licence

GPLv3. See `LICENSE`.

Author: TABARC-Code

## Running the tests

No WordPress needed for the smoke tests: `php tests/run.php` and `node tests/scaling.test.js`. They use cut-down stubs, so they catch daft mistakes, not everything.

## Changelog

- **1.2.2** — Accessibility pass on the card, calculator and safety block: screen reader text where colour or a new tab was the only clue, visible focus, better contrast on the small grey text, and the calculator announces its results.
- **1.2.1** — Stock mode: one shared shelf, or per user (each person's own stock on their profile page). Setting lives under Material CSV.
- **1.2.0** — Optional stock status for library materials (in stock, running low, empty), CSV import and export, and a shopping list that counts low and empty materials even when you own them. Also fixed "ready to material", which was a find-and-replace casualty.
- **1.1.0** — New `[craft_recipe_list]` shortcode and a matching block for a grid of recipes, optionally for a single craft type.
- **1.0.3** — Units accept the spellings people actually type (grams, millilitres, tablespoon, fl. oz) instead of quietly turning into pieces.
- **1.0.2** — Security pass. REST writes to recipe and library fields are sanitised like the editor's, and public submissions and JSON imports have size limits.
- **1.0.1** — Link card shows the recipe's craft type and yield rather than a hard-coded label.
- **1.0.0** — First release. Forked from Miniature Paint Recipes.
