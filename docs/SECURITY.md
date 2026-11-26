# Security review

Static read of every PHP template and class. Nothing was run against a live site.

## Checked and fine

- Every form and admin action has a nonce and a capability check: recipe meta, material meta, equivalents, tools (export, import, purge, safety page).
- REST: `crc/v1/owned` needs a logged-in user and validates the material; `crc/v1/materials` needs `edit_posts`. Post meta writes over REST go through sanitise callbacks.
- Database: the equivalents table uses `insert`, `delete` and `prepare` with formats. The two unprepared queries contain no user input.
- Output: escaped at the point of output. The raw echoes are core-generated image markup and the safety box, which escapes internally. JSON-LD uses the `JSON_HEX_*` flags.
- Public submissions: honeypot, nonce, per-address rate limit, moderation queue, no URLs accepted.
- Affiliate links: `http` and `https` only, `rel="sponsored nofollow noopener"`.
- Password-protected recipes show nothing in cards, link cards or the print view.

## Changed in this pass

- Swatch colours are validated again at output, so only a plain `#rrggbb` can ever reach a `style` attribute, whatever is in the database.
- Shop links are escaped with an explicit `http`/`https` list at output.
- The material library save handler now skips revisions.

## Left alone, on purpose

- The materials search endpoint returns library data to anyone who can edit posts. That is the point of it.
- Safety wording is a prompt, not advice. The plugin never validates quantities or mixes.

## Not covered

- No automated scanner such as PHPCS or a dependency audit has been run. A real install test is still needed.
