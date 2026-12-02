=== Craft Recipe Cards ===
Contributors: tabarccode
Tags: recipes, crafts, resin, cooking, how-to
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Show what you make. Craft recipe cards with amounts, scaling, timings, safety notes and shop links.

== Description ==

Recipe cards for makers. Cooking, resin, metal etching, soap and candles, ceramics, woodwork, polymer clay, beads, yarn, sewing, painting.

* Materials and equipment with amounts and units
* Scale the whole recipe by yield (ratios in parts or % stay fixed)
* Steps with working time, wait or cure time, temperature, and tools
* Per-material shop links, marked sponsored, with a disclosure
* Safety block per project, plus a draft Craft Safety Information page created on activation
* Shortcodes, blocks, print view, HowTo structured data
* Material library, substitutes, and a personal stash and shopping list

The safety block is a prompt, not a guarantee. Always follow the manufacturer's data sheet.

== Installation ==

1. Upload the `craft-recipe-cards` folder to `/wp-content/plugins/`.
2. Activate it.
3. Review and publish the draft Craft Safety Information page.
4. Add recipes under Craft Recipes.

== Changelog ==

= 1.4.0 =
* The calculator accepts decimals.
* Fixed: the shopping list now really includes owned materials that are low or empty (it was meant to since 1.2.0). The recipe card's own shopping list does too.
* Optional copy of stock across when switching between shared and per-user stock.
* Deleting the plugin keeps your data unless you tick the new option on the Tools page.
* The public submission form works behind page caching. New filters: crc_client_ip and crc_max_pending_submissions.
* Recipe list: paginate="1". CSV import no longer duplicates materials that never had a code.

= 1.3.0 =
* Security hardening: length limits on recipe fields and CSV imports, step images must be real attachments, a ceiling on pending public submissions, equivalents only between library materials, and stricter hex colour and number checks.

= 1.2.5 =
* The recipe editor now warns when a material's unit wasn't recognised and was saved as "pcs", instead of doing it silently.

= 1.2.4 =
* Material CSV import now names any stock value it didn't understand (it still treats it as in stock, but no longer says nothing).

= 1.2.3 =
* Uninstall now also removes the stock mode setting and per-user stock, which it used to leave behind.

= 1.2.2 =
* Accessibility pass on the recipe card: screen reader text for swatches, "I own this" boxes and links that open a new tab, a described and announced scaling calculator, visible keyboard focus, stronger contrast on small grey text and button borders, and reduced motion respected.

= 1.2.1 =
* Stock can now be one shared shelf (default) or per user. Set it under Material CSV; in per-user mode people set their own stock on their profile page.

= 1.2.0 =
* Library materials get an optional stock status (in stock, running low, empty), with CSV import and export under Material CSV. The shopping list now includes owned materials that are low or empty.
* Fixed leftover wording in the recipes-you-can-make list ("ready to material" is now "ready to make").

= 1.1.0 =
* New [craft_recipe_list] shortcode and Craft Recipe List block: a grid of recipes, optionally for one craft type.

= 1.0.3 =
* Units now accept common spellings such as grams, millilitres and tablespoon, rather than falling back to pieces.

= 1.0.2 =
* Security pass: recipe and library fields written through the REST API are now sanitised the same way as the editor. Public submissions and JSON imports have size limits.

= 1.0.1 =
* Link card now shows the recipe's craft type and yield instead of a fixed "Material recipe" label.

= 1.0.0 =
* First release. Forked from Miniature Paint Recipes and generalised for all crafts.
