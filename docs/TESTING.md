# Manual test checklist

For a real WordPress install. The automated checks (`php tests/run.php`, `node tests/scaling.test.js`) use cut-down stubs, so they catch daft mistakes and nothing more. Everything below is untested on a live site as of this writing, so tick it off yourself and note what broke.

Use a throwaway site, WordPress 6.0 or newer, PHP 7.4 or newer. Have three accounts handy: an administrator, an author (or contributor), and a plain subscriber. Turn on `WP_DEBUG` and `WP_DEBUG_LOG` and check the log at the end.

## 1. Activation

- [ ] Plugin activates with no notices or warnings.
- [ ] **Craft Recipes** appears in the admin menu, with Material Library, Equivalents, Tools and Material CSV under it (names as they appear on your install).
- [ ] A draft page called Craft Safety Information exists. It must not be published by itself.
- [ ] Deactivate and reactivate: no second safety page appears.

## 2. Writing a recipe (admin)

- [ ] Add a recipe. The Recipe details, Safety and Shortcodes boxes show.
- [ ] Set a craft type, what you made, yield and size. Save, reload, check they stuck.
- [ ] Add materials with amounts and units. Try the awkward ones: `g`, `ml`, `tsp`, `drops`, `parts`, `%`, and a spelling like "grams" or "tablespoon".
- [ ] Add steps with working time, wait or cure time, temperature, tools and an image.
- [ ] Add a shop link. Try `https://example.com`, then `javascript:alert(1)` and `ftp://example.com`; only the first should survive.
- [ ] Fill in the Safety box, save, and check it shows on the front end.
- [ ] Paste something silly into a text field (`<script>alert(1)</script>`). It should come out harmless on the front end.

## 3. The card (front end)

- [ ] `[craft_recipe id="N"]` shows the full card.
- [ ] Change the yield. Weights and volumes scale; parts and per cent do not.
- [ ] Try the edges: 0.01, 2.5, 100000, 0, a negative number, 100001, text, and empty. 0.01 to 100000 (decimals included) is accepted; the rest should be refused with a message, not break the page.
- [ ] Shop links open in a new tab, are marked `sponsored nofollow noopener` (view source), and the disclosure appears only when links are present.
- [ ] Print view works and looks sensible on paper or print preview.
- [ ] View page source: HowTo JSON-LD is present and valid (Google's Rich Results Test works for this).
- [ ] A password-protected recipe shows nothing in the card, link card, list or print view until unlocked.

## 4. Link card and list

- [ ] `[craft_recipe_link id="N"]` shows the craft type and yield, not a fixed label.
- [ ] `[craft_recipe_list]` shows a grid of published recipes only. A draft must not appear.
- [ ] `[craft_recipe_list craft="resin"]` shows only resin. `craft="nonsense"` shows nothing.
- [ ] `limit`, `columns`, `orderby`, `order` and `image="0"` behave. Out-of-range values (`limit="999"`) are clamped rather than obeyed.
- [ ] `craft="other"` includes recipes with no type saved.

## 5. Blocks

- [ ] Craft Recipe, Craft Recipe Link and Craft Recipe List blocks appear in the inserter.
- [ ] Each picks a recipe or craft type, renders in the editor, and renders on the front end.
- [ ] No console errors in the browser dev tools.

## 6. Material library, equivalents, stock

- [ ] Create a library material with brand, range, code and hex colour.
- [ ] Add an equivalent between two materials and check it appears on a recipe.
- [ ] Material CSV: export, edit in a spreadsheet, paste back. Matching title plus code updates the row; a new row creates one.
- [ ] CSV edge cases: stock typo (becomes "ok", known), a header-only paste, more than 1000 rows (should be refused), stray quotes and commas in titles.
- [ ] Stock mode **Shared**: set a material to low and empty, check `[craft_shopping_list ids="N"]` as a logged-in reader who owns it. Low and empty should be listed as needed.
- [ ] Stock mode **Per user**: set stock on your own profile page. Another user's stock must not affect yours. Switching mode copies nothing unless the "copy the current stock across" box is ticked.
- [ ] Tick that box while switching Shared to Per user: each owner of a material marked low gets it marked low on their profile, anything they'd already set is untouched. Switch back with it ticked: your own stock becomes the shared stock.
- [ ] On a recipe card, as a logged-in reader, tick "I own this" on a material marked low: the card's shopping list shows it with "(running low)".
- [ ] Logged out, `[craft_shopping_list]` and `[craft_recipes_ready]` ask the reader to log in.
- [ ] "I own this" ticks save, survive a reload, and need a logged-in user.

## 7. Public submissions

- [ ] `[craft_recipe_submit]` shows the form to a logged-out visitor.
- [ ] Submit one: it lands as **pending**, not published.
- [ ] Links in the text are rejected.
- [ ] Sixth submission within an hour from the same address is refused (administrators are exempt).
- [ ] Page caching: with a caching plugin on, load the form, wait past the nonce lifetime, submit. Visitors get a signed token that lasts a week, so it should still work. Logged in, the nonce applies instead, so keep logged-in views out of the cache. After a week, expect "This form has expired" rather than a silent failure.

## 8. Permissions

- [ ] As a subscriber, `/wp-json/crc/v1/materials` returns 401 or 403. As an author it returns results.
- [ ] Logged out, a POST to `/wp-json/crc/v1/owned` is refused.
- [ ] As a non-admin, the Tools and Material CSV pages are not reachable by URL.
- [ ] Tools page actions (export, import, purge, safety page) fail without a valid nonce. Reload an old page's form after logging out and back in to try it.

## 9. Tools: export, import, purge

- [ ] Export JSON, then import it into a fresh site. Recipes, steps and materials come across.
- [ ] Import junk, empty text, and JSON that isn't from this plugin. Each should give a plain error.
- [ ] Purge cache works and shows its message.

## 10. Accessibility spot check

- [ ] Tab through the card. Focus is always visible, nothing traps it, and the sticky toolbar doesn't hide the focused item.
- [ ] Screen reader (NVDA, VoiceOver or similar): swatches and "I own this" boxes say which material they belong to, new-tab links say so, and the calculator announces its result.
- [ ] Zoom to 200 per cent and check it still reads.
- [ ] Check contrast of the card against your actual theme; the card inherits some theme colours.
- [ ] The print template, admin metaboxes and block editor UI haven't been audited at all.

## 11. Uninstall

Do this last, on the throwaway site.

- [ ] First delete with the Tools page option "Delete all recipes..." **unticked**: recipes and materials must still be there afterwards.
- [ ] Reinstall, tick the option, save, then delete the plugin from the Plugins screen.
- [ ] Recipes and library materials are gone, the equivalents table is dropped, and the `crc_*` options and the `_crc_*` user meta are removed (including stock mode and per-user stock as of 1.2.3), and the craft, brand and range terms.
- [ ] The Craft Safety Information page is left alone, on purpose.

## 12. Housekeeping

- [ ] `debug.log` has no PHP notices or warnings from `craft-recipe-cards`.
- [ ] Not yet tried at all: multisite, PHP 8.3 and later, and a block theme versus a classic theme. Worth a note if you do.
