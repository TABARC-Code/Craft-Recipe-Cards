# Backlog

Worked top to bottom, one item per run. Ticked means done on `dev`, not merged.

- [x] PHP stub harness and smoke tests (`tests/run.php`, `tests/scaling.test.js`)
- [x] Review templates/link-card.php, class-crc-block.php and block JS for leftover paint or miniature wording and for the new fields (craft label, yield, wait time)
- [ ] Security pass: nonces, capability checks, escaping on every output, REST permission callbacks, affiliate link URL handling
- [ ] Make normalise_unit accept common spellings (grams, millilitres, tablespoon and so on)
- [ ] Manual WordPress Coding Standards review of the new classes
- [ ] Shortcode and block for listing recipes by craft type (archive-style grid), with escaping
- [ ] Optional stock status (ok, low, empty) for library materials with CSV import/export and a shopping list that includes low and empty
- [ ] Accessibility pass on card, calculator and safety block (labels, contrast, keyboard)
- [ ] Improve README and docs in Matt's voice
- [ ] Write docs/TESTING.md, a manual test checklist for a real WordPress install

## Found along the way

- Link card had a hard-coded "Material recipe" eyebrow and no yield; fixed in 1.0.1. Block PHP and block JS had no leftover paint or miniature wording. The only remaining "paint" is the legitimate painting craft type and a Hobbycraft placeholder.
- The link card swatches only show when materials have a hex colour, which suits painting and dyeing but is blank for most other crafts. Fine, just noting it.

- The calculator only accepts whole-number quantities (1 to 100000), so you can't scale to 2.5 servings. Probably deliberate, but worth a decision from Matt.
- `normalise_unit` silently turns anything unrecognised into `pcs`, so "grams" becomes "pcs". Covered by the normalise_unit item.
- The scaling code lives inline in templates/card.php. The test extracts it from there, which is fragile if the markup around it moves. Moving it into assets/js would be tidier.
- The harness stubs are approximations of WordPress functions, not the real thing. They don't replace testing on a real install.
