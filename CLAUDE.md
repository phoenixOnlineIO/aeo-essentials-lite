# AEO Essentials Lite

The free plugin: author boxes, FAQs, page data and (next) `/llms.txt`. Slug and text domain `aeo-essentials`. WordPress 7.0+, PHP 8.1+. Everything in this repo may become public.

This repo is normally checked out as `lite/` inside the orchestrator repo, which holds the design (`../docs/phase-1/`), tests (`../tests/`) and tools (`../tools/`).

- Namespace `phx\AeoEssentials`, one class per file in `src/`. Prefix hooks, options and shortcodes `phx_aeo_essentials_`, meta `_phx_aeo_essentials_`, blocks and assets `phx-aeo-essentials`.
- camelCase methods, strict comparisons, docblocks, closing-brace comments. Modules start only when switched on.
- Callbacks on core or third-party hooks take `mixed` arguments with defaults and check them. Other plugins pass unexpected values.
- Escape late. Print page data only through `Core\Encoder`. Never output emails, logins or facts that readers cannot see.
- Never add Pro, licence, update or remote-request code, client names or secrets.
- Limits: no queries or assets for unused features; at most 4 extra queries on a page and 6 on a list, whatever its length.
- Keep the version in `aeo-essentials.php` (twice) and `readme.txt` the same, and update the changelog.
- `.claude/`, `CLAUDE.md` and Git files are left out of the ZIP by the build.
