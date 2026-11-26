# Research notes

Before forking, I looked at what other WordPress recipe and inventory plugins do, to see what was worth borrowing as an idea. Nothing here was run. Everything was read statically.

## Looked at

| Plugin | Licence (from header) | Useful idea |
|---|---|---|
| WP Recipe Maker | GPL-2.0+ | Adjustable servings, unit handling |
| Cooked | GPLv2 or later | Clean card layout, print view |
| Blossom Recipe Maker | GPL-2.0+ | Structured times and notes |
| Recipe Manager | GPL v3 | Simple recipe post type |
| Recipes | GPLv3 or later | Basic recipe fields |
| WP Inventory Manager | GPLv2 or later | Stock tracking and low-stock flags |
| Plugixa Inventory (free) | GPL-2.0-or-later | Inventory list patterns |

Four small GitHub repos (Sunnieya inventory plugin, beiad12 ai-chef-helper, n0r1 simple-recipes, and the Plugixa one above) were read the same way. A quick header grep found no licence in three of them, which proves nothing either way, so I treated them as unlicensed and took nothing from them.

## What came out of it

- Amount plus unit per ingredient, scaled by a reader-chosen yield. Ratio units (parts, %) must not scale.
- Time split into working time and wait time. Resin and clay live in the wait.
- Temperature as a plain text field per step. Conditions matter more than a number.
- Per-material shop links with disclosure.
- Stock status (low, empty) is the obvious next feature. It belongs to the original paint plugin first.

## Not borrowed

No code was copied from any plugin above. The calculator, safety block, units list and craft types are written for this plugin. If you spot something that looks familiar, tell me and I will check the licence.

## Flags

- Safety: no quantities are validated, no mixing advice is given, and the manufacturer data sheet is always named as the authority. This is deliberate.
- The original Miniature Paint Recipes plugin registered its activation hook inside `plugins_loaded`, so it never fired on activation. This fork registers it at top level. The original needs the same fix.
- The original Tools screen loaded its assets on the wrong hook name. Fixed here.
