# Contributing

## Layout

| Path | What |
|---|---|
| `lib/core.js` | parsing, port maths, search, checks, exports. No DOM, no network. |
| `lib/app.js`, `lib/app.css` | the interface (plain JavaScript, no libraries) |
| `api.php` | stores data in FPP's config folder, reads FPP's models and outputs, serves the three assets |
| `portfinder.php`, `menu.inc`, `pluginInfo.json`, `scripts/` | the FPP plugin wrapper |
| `tools/build_offline.js` | builds the offline page from files on your computer |
| `examples/` | a made-up show to try things with |
| `tests/` | `core.test.js`, `ui.test.js` (jsdom), `api.test.js` (real PHP over HTTP) |

## Running the tests

```
npm install
npm test
```

Needs Node 20+. The API tests start PHP's built-in server and are skipped if `php` is not installed.

## Ground rules

- No runtime dependencies. The plugin has to work on a bare FPP.
- Text from files (prop names, notes) goes into the page as text nodes, never as HTML. Keep it that way.
- Never guess a number the files do not give: leave it unknown and say so (see how pixel counts are handled).
- A file that fails to import is the best bug report. Add it (anonymised) as a fixture in `tests/fixtures/` with a test.
- Keep `README.md`, `docs/` and `CHANGELOG.md` in step with behaviour.
