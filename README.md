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
| `[craft_recipe_list craft="resin"]` | Grid of recipes. Optional: `craft` (a craft type key, or `all`), `limit` (1 to 48, default 12), `columns` (1 to 4), `orderby` (`date`, `title`, `modified`), `order` (`ASC` or `DESC`), `image` (`0` hides images), `paginate` (`1` splits it into pages, `limit` being the page size). Published recipes only. |
| `[craft_safety]` | A link to the safety page. It does not paste the page text in. |
| `[craft_recipe_submit]` | The public submission form. Submissions land as pending, so nothing appears until you approve it. |
| `[craft_recipes_ready]` | Logged-in readers only: recipes they can make from the materials they've marked as owned. |
| `[craft_shopping_list ids="12,34"]` | Logged-in readers only: what's missing for those recipes (up to 20). Materials marked low or empty count as missing, even if the reader owns them. |

The blocks are the same three recipe views: Craft Recipe, Craft Recipe Link and Craft Recipe List.

### Craft type keys

The `craft` argument on `[craft_recipe_list]` takes the key, not the label. Unknown keys list nothing, which is deliberate: the alternative is showing everything and wondering why.

| Key | Label |
|---|---|
| `cooking` | Cooking and baking |
| `resin` | Resin and casting |
| `etching` | Metal etching and engraving |
| `soap_candles` | Soap and candle making |
| `ceramics` | Clay, ceramics and glazes |
| `woodwork` | Woodwork and leather |
| `polymer_clay` | Polymer clay |
| `jewellery` | Beads and jewellery |
| `yarn` | Crochet and knitting |
| `sewing` | Sewing and textiles |
| `painting` | Painting and miniatures |
| `other` | Other craft (also catches recipes with no type saved) |

Developers can add or change types with the `crc_craft_types` filter.

## Stock and the shopping list

Library materials can carry a stock status: in stock, running low, or empty. Under **Craft Recipes → Material CSV** you can export the library, edit it in a spreadsheet, and paste it back. The header row needs `title`; `brand`, `range`, `code`, `hex` and `stock` are optional, and `stock` is `ok`, `low` or `empty`. A row matching an existing title and code updates that material, and imports stop at 1000 rows.

The same page has a stock mode setting. **Shared** (the default) means one shelf for the whole site, which suits a single maker. **Per user** means each person sets their own stock on their profile page. Switching between them doesn't copy anything unless you tick "copy the current stock across" on the same page. Shared to per user gives each person the shared stock for the materials they own, without overwriting anything they've already set. Per user to shared takes the stock of whoever is saving the setting, because there's no single right answer on a multi-user site. Nothing is deleted either way.

## Tools page and REST endpoints

**Craft Recipes → Tools** (administrators only) exports recipes as JSON, imports JSON the plugin exported, purges the cache, and creates the safety page if it's missing. Imports reject anything that isn't the plugin's own format and stop at 500 recipes. The safety page arrives as a draft, so read it before you publish it.

There are two REST routes under `crc/v1`. `POST /owned` sets whether the logged-in user owns a material (`material_id`, `owned`). `GET /materials` searches the library for the block editor, takes `q` and `per_page` (up to 50), and needs the `edit_posts` capability. Neither has been tried on a real install, so treat them as internal rather than a promise.

## Hooks

- `crc_affiliate_disclosure` — change the disclosure wording.
- `crc_craft_types` — add or alter craft types.
- `crc_template_path` — point a template somewhere else.
- `crc_safety_boilerplate_sections` — edit the default safety page sections.
- `crc_init` — runs once the plugin has loaded.

## Templates

Copy `templates/card.php`, `templates/print.php` or `templates/link-card.php` into `your-theme/crc/` to override them.

## About the safety side

I am not a chemist, a solicitor, or your mother. The safety block is a prompt to say the sensible things, not a certificate. The plugin never checks quantities, never claims a mix is safe, and always points people at the manufacturer's data sheet. If you publish resin, solvents, acids, or anything that gets hot, read the data sheet and say what it says. The default page uses UK wording (999, NHS 111). Change it if you are elsewhere.

## Known limits

- Unit conversion between systems is not done. Amounts scale, they do not convert.
- Amounts are stored per recipe yield. If you change the yield later, check the amounts too.
- Not tested on multisite.
- Scaling accepts any number from 0.01 to 100000, decimals included. Amounts are rounded to two places for display.
- Units that aren't recognised quietly become `pcs`. Common spellings like grams and tablespoon are understood, but the list is mine and isn't exhaustive.
- The submission form gives visitors a signed token that lasts a week, so it survives page caching; logged-in users get a normal nonce, so keep the logged-in version out of the cache. A form older than a week asks for a reload.
- The submission rate limit (five an hour) goes by the visitor's address (`REMOTE_ADDR`). Behind a proxy or CDN everyone shares one limit. If you trust your proxy's header, return the real address from the `crc_client_ip` filter. Don't trust `X-Forwarded-For` blindly; anyone can send one.
- Public submissions stop at 200 waiting for moderation (filter `crc_max_pending_submissions`). The check isn't atomic, so a burst can overshoot it by a few.
- `[craft_recipe_list]` shows up to 48 at a time; add `paginate="1"` to split it into pages with previous and next links.
- Unrecognised units are warned about in the recipe editor only. JSON import, the public form and REST writes still fall back to `pcs` quietly.
- The step name "Step N" inside the structured data (JSON-LD) isn't translated, on purpose: search engines get it in English.
- Everything so far has been checked with cut-down stubs and by reading the code, not on a live WordPress install. `docs/SECURITY.md` has the details, and `docs/TESTING.md` will have the manual checklist.

## Licence

GPLv3. See `LICENSE`.

Author: TABARC-Code

## Running the tests

No WordPress needed for the smoke tests: `php tests/run.php` and `node tests/scaling.test.js`. They use cut-down stubs, so they catch daft mistakes, not everything.

## Changelog

- **1.4.0** — The calculator takes decimals (2.5 servings, finally). Fixed the shopping list: low and empty stock was supposed to count since 1.2.0 and didn't, because I never wired it up. It now does, on the `[craft_shopping_list]` shortcode and on the card's own list. Tick-box to copy stock across when you switch stock mode. Deleting the plugin no longer deletes your recipes unless you opt in on the Tools page (and it now removes the terms too). The submission form survives page caching, `crc_client_ip` filter for proxies, `paginate="1"` on the recipe list, and CSV import stops duplicating materials that never had a code.
- **1.3.0** — Hardening pass. Length limits on recipe fields and CSV rows, step images have to be real attachments, public submissions stop when 200 are already waiting for moderation (filter: `crc_max_pending_submissions`), equivalents only link library materials, and the hex and number checks no longer let a trailing newline through. Nothing was exploitable that I could find, but "nothing I could find" isn't a guarantee.
- **1.2.5** — Unrecognised units now get a warning in the editor, rather than quietly turning into "pcs" and hoping you wouldn't notice.
- **1.2.4** — CSV import tells you which stock values it couldn't read, rather than quietly shrugging and calling them in stock.
- **1.2.3** — Uninstall clears the stock mode setting and per-user stock too. It used to leave them lying about.
- **1.2.2** — Accessibility pass on the card, calculator and safety block: screen reader text where colour or a new tab was the only clue, visible focus, better contrast on the small grey text, and the calculator announces its results.
- **1.2.1** — Stock mode: one shared shelf, or per user (each person's own stock on their profile page). Setting lives under Material CSV.
- **1.2.0** — Optional stock status for library materials (in stock, running low, empty), CSV import and export, and a shopping list that counts low and empty materials even when you own them. Also fixed "ready to material", which was a find-and-replace casualty.
- **1.1.0** — New `[craft_recipe_list]` shortcode and a matching block for a grid of recipes, optionally for a single craft type.
- **1.0.3** — Units accept the spellings people actually type (grams, millilitres, tablespoon, fl. oz) instead of quietly turning into pieces.
- **1.0.2** — Security pass. REST writes to recipe and library fields are sanitised like the editor's, and public submissions and JSON imports have size limits.
- **1.0.1** — Link card shows the recipe's craft type and yield rather than a hard-coded label.
- **1.0.0** — First release. Forked from Miniature Paint Recipes.
