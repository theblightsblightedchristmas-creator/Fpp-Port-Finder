# Changelog

## 1.0.0 (2026-12-18)

First full release.

- Find by prop name, controller, port (`p10`, `yard 10`, `serial:4`) or channel number.
- Imports `xlights_rgbeffects.xml`, `xlights_networks.xml` and the Export Models file (`.xlsx`, `.csv`, `.tsv`).
- Port map per controller with chain order, load bars and free ports; serial/DMX ports kept separate from pixel ports.
- Multi-string props (trees, matrices) use consecutive ports, with a setting to turn it off.
- Checks for overloaded and nearly full ports, overlapping channels, missing ports, ports a controller does not have, files that disagree, and FPP channel mismatches.
- Reads this FPP's own pixel outputs and overlay models automatically.
- Corrections and extra props that survive re-imports.
- Offline single-file page, wiring-sheet printing, CSV and JSON export, `tools/build_offline.js`.
- Light and dark themes; phone-friendly layout.
