# Backlog

Worked top to bottom, one item per run. Ticked means done on `dev`, not merged.

- [x] PHP stub harness and smoke tests (`tests/run.php`, `tests/scaling.test.js`)
- [x] Review templates/link-card.php, class-crc-block.php and block JS for leftover paint or miniature wording and for the new fields (craft label, yield, wait time)
- [x] Security pass: nonces, capability checks, escaping on every output, REST permission callbacks, affiliate link URL handling
- [x] Make normalise_unit accept common spellings (grams, millilitres, tablespoon and so on)
- [x] Manual WordPress Coding Standards review of the new classes
- [x] Shortcode and block for listing recipes by craft type (archive-style grid), with escaping
- [x] Optional stock status (ok, low, empty) for library materials with CSV import/export and a shopping list that includes low and empty
- [x] Accessibility pass on card, calculator and safety block (labels, contrast, keyboard)
- [x] Improve README and docs in Matt's voice
- [x] Write docs/TESTING.md, a manual test checklist for a real WordPress install

## Found along the way

- Link card had a hard-coded "Material recipe" eyebrow and no yield; fixed in 1.0.1. Block PHP and block JS had no leftover paint or miniature wording. The only remaining "paint" is the legitimate painting craft type and a Hobbycraft placeholder.
- The link card swatches only show when materials have a hex colour, which suits painting and dyeing but is blank for most other crafts. Fine, just noting it.

- The calculator only accepts whole-number quantities (1 to 100000), so you can't scale to 2.5 servings. Probably deliberate, but worth a decision from Matt.
- `normalise_unit` silently turns anything unrecognised into `pcs`, so "grams" becomes "pcs". Covered by the normalise_unit item.
- The scaling code lives inline in templates/card.php. The test extracts it from there, which is fragile if the markup around it moves. Moving it into assets/js would be tidier.
- The harness stubs are approximations of WordPress functions, not the real thing. They don't replace testing on a real install.

- Security pass (1.0.2): nonces, capability checks and REST permission callbacks were already in place. Fixed: recipe, step, craft and library meta had no sanitize callback for REST writes, so a contributor could store unsanitised values; output was escaped anyway, so this was defence in depth. Added input caps to the public submission form and a 500-item cap on JSON import. Affiliate links are http/https only on save, escaped with esc_url on output, and carry `rel="sponsored nofollow noopener"`.
- The public submission form relies on a nonce, which breaks on aggressively page-cached sites (the nonce goes stale). Worth a line in the docs. The rate limit keys on REMOTE_ADDR, so sites behind a proxy that doesn't pass the real address will share one limit of five an hour.
- Block editor / REST: the `/materials` search is limited to users who can edit posts. Intentional, but not tested on a real install.
- Not checked on a real WordPress install; stubs only.

- normalise_unit (1.0.3) now maps common spellings; anything still unrecognised falls back to `pcs` silently. Maybe worth a visible warning in the editor. Alias list is mine, not exhaustive.

- WPCS review (no change in behaviour, so no version bump): `phpcs` isn't installed here, so this was a manual read plus greps. Fixed Yoda conditions across renderer, plugin, schema and templates, and converted the equivalents and material library classes from spaces to tabs. Superglobals were already unslashed and sanitised, nonces are checked before use, `in_array` calls are strict, text domains are consistent, and the equivalents queries use `prepare` where there's input. The one unprepared query is static, and now says so in a comment.
- Still open from the review: array double-arrow alignment and inline docblocks are inconsistent in places, and the JSON-LD step fallback "Step %d" in class-crc-schema.php isn't translatable (arguably right for structured data, but it's a decision). Not run through real phpcs, so expect it to find more.

- Recipe list (1.1.0): `[craft_recipe_list]` and the Craft Recipe List block share `CRC_Listing`. Arguments are clamped and whitelisted in `parse_args()` (tested). Unknown craft keys list nothing rather than everything. Only published recipes are listed, so drafts never leak. Not tried on a real WordPress install: the WP_Query meta query and the block editor UI are untested. The `other` type matches recipes with no stored type as well. No pagination yet. Craft type keys in the shortcode are the internal keys (`resin`, `soap_candles`, `polymer_clay`), which the docs don't list yet.

- Stock status (1.2.0): `CRC_Stock` holds the normalising and CSV code and is tested (`tests/run.php`). Stock is per library material, site-wide, not per user, so it suits a single crafter's library; on a multi-user site everyone shares one shelf. A typo in the stock column quietly becomes "ok" rather than an error. CSV import matches existing materials on title plus code, so a material that never had a code saved may be duplicated on first import. The `[craft_shopping_list]` shortcode uses stock; the in-card shopping list (card.php, JS) doesn't, because it only knows what's owned. Import is a pasted textarea capped at 1000 rows, not a file upload, to match the JSON import. Admin pages and the shortcode are untested on a real WordPress install.
- Found a find-and-replace casualty: "ready to material" and "can material with" in the collection class were leftovers from "paint". Fixed in 1.2.0. Worth grepping for other odd "material" phrasing in translatable strings.

- Stock mode (1.2.1, Matt asked for both): `crc_stock_mode` option, `site` (default) or `user`. In user mode the shopping shortcode reads the user's own map (`_crc_user_stock`, set on their profile page, only for materials they own) and ignores the material's stock field. Unset means ok. Switching modes doesn't copy data either way. Only the profile page edits per-user stock; there's no front-end control or REST endpoint yet, which might be wanted. Untested on a real install.

- Matt's decisions on stock (26 Nov): no front-end stock control or REST endpoint for now; the profile page is enough. Switching stock mode stays non-copying.
- [ ] Maybe later: a "copy current stock across when switching mode" option (site to per-user, and back), ideally a tickbox next to the mode setting. Only if it's simple.

- Accessibility (1.2.2): done by reading the markup and CSS, not with a screen reader or an axe run, so it's a best effort. Fixed: swatch colour and "I own this" had no accessible names that told materials apart; new-tab links didn't say so; calculator results weren't announced and the input had no description or invalid state; toolbar had no group name; no visible focus style; `#777` text was just under 4.5:1 and pale button borders were under 3:1. Still unchecked: contrast against a theme's own colours (the card inherits fonts and some colours from the theme), the admin metaboxes, the block editor UI, and the print template. The sticky toolbar can cover focused elements, so anchors got `scroll-margin-top`, which is a guess at its height.

- README (docs only, no version bump): added the shortcodes that were missing, the craft type keys, a stock and shopping list section, hooks, and the known limits collected from earlier runs. Facts were checked against the code; the craft key labels and hook names come straight from it. Not covered yet: the Tools page (export, import, purge) and the `crc/v1` REST endpoints aren't described in the README.

- TESTING.md written. While writing the uninstall step I found uninstall.php left `crc_stock_mode` and the `_crc_user_stock` user meta behind; fixed in 1.2.3. Not checked: whether uninstall should also remove taxonomy terms. The checklist's menu item names and exact error wording are from reading the code, so tweak them if a real install says otherwise.
- Backlog seed is now fully ticked. Open items for Matt: decimal quantities in the calculator, and the optional copy-stock-on-mode-switch.

- README (docs only): added the Tools page and the two `crc/v1` REST routes, from reading the code. Grepped translatable strings for more find-and-replace casualties like "ready to material" and found none. Backlog seed stays fully ticked; what's left is Matt's decisions (decimal quantities, copy-stock-on-switch) and testing on a real WordPress install.

- CSV stock typos (1.2.4): the import still treats an unrecognised stock value as "ok" (deliberate, so a typo can't put something on the shopping list), but the result notice now names up to ten affected materials. Recognised spellings are the same list `normalise()` uses plus ok, in stock, fine and good. Admin notice untested on a real install.

- Copy-stock-on-switch (not built, needs Matt): site to per-user is doable (copy each material's stock into the map of every user who owns it), but per-user to site has no obvious answer on a multi-user install, because there's no single user whose shelf wins. Suggest only offering site to per-user, or per-user to site using the current admin's map, with a tickbox and a clear warning. Left unticked until Matt picks. Checked this run: every PHP file lints, JS passes `node --check`, `tests/run.php` reports 93 checks and 0 failed.

- Unit warning (1.2.5): `CRC_Crafts::resolve_unit()` and `is_known_unit()` split out of `normalise_unit()`. Saving a recipe in the editor with an unreadable unit stores it as `pcs` as before, and a one-off admin notice (per-user transient, five minutes) names the units. Only the editor save path warns; JSON import, the front-end submission form and REST writes still fall back silently. The editor's unit dropdown means this mostly bites on pasted or imported data. Notice untested on a real install.

- Health check (27 Nov, 03:20 UTC): every PHP file lints, JS passes `node --check`, `tests/run.php` reports 97 checks and 0 failed, scaling test ok. Nothing new found. Still waiting on Matt: decimal quantities in the calculator, and copy-stock-on-switch. Recipe list pagination is the obvious next feature if he wants one.

- Hardening pass (1.3.0, 28 Nov): read every save path, REST route, import/export, the public submission form and all output. Nonces, capability checks, REST permission callbacks and escaping were already in place. Changed: per-field length caps on materials and steps (500 chars, step body 10,000), subject/size/yield capped, step `media_id` must be an attachment, global cap on pending public submissions (default 200, filter `crc_max_pending_submissions`), equivalents must be two library materials with notes capped at 500, brand and range terms capped (20 terms, 100 chars each), CSV title and code capped, profile save no longer wipes the preferred brand when the field isn't submitted, regexes use `/D` so a trailing newline can't pass, schema ignores shortcode text in descriptions and can't overflow on absurd time figures. 111 checks pass. Still stubs only: none of this has run on a real WordPress install.
- Open for Matt: uninstall.php deletes every recipe and library material with no confirmation or opt-in. That's deliberate in the original design but it's the most destructive thing in the plugin; consider a "delete data on uninstall" setting, off by default. Not changed.
- Open: the public submission nonce goes stale on page-cached sites and the rate limit keys on REMOTE_ADDR (shared limit behind proxies). Documented, not fixed. Pending cap check isn't atomic, so a burst can overshoot it slightly.

- Backlog cleared (1.4.0, 2 Dec). Done: decimal quantities (0.01 to 100000, decimal comma accepted); copy-stock-on-switch tickbox (site to user seeds owners without overwriting, user to site uses the saving admin's map, nothing deleted); optional delete-on-uninstall setting, off by default, which now also removes terms; signed seven-day token for the public form so page caches don't break it (logged-in users keep a nonce); `crc_client_ip` filter for proxies; CSV import matches materials that never had a code; `paginate="1"` for the recipe list and block; the card's own shopping list now counts low and empty stock.
- Found and fixed along the way: the `[craft_shopping_list]` shortcode never used stock at all. The `$restock` variable was declared and never filled, so the 1.2.0 changelog was ahead of the code. Now real and tested by reading, not on a live site.
- Deliberately not done: moving the calculator maths out of templates/card.php into its own JS file (the test still extracts it from the template; works, a bit ugly, and moving it risks the card for no user benefit); translating "Step N" inside JSON-LD (English on purpose for search engines); unit warnings outside the editor; atomic pending-submissions cap; a front-end stock control (Matt said no). None of it blocks anything.
- Still true: stubs and reading only, nothing run on a real WordPress install. docs/TESTING.md has the checklist.
