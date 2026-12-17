# Port Finder (FPP 10.6)

Search a prop name or a channel number and see which controller/port it is on.

* Reads this FPP's own pixel outputs (BBB / Pi hat / DPI `co-*.json`) and FPP models (`model-overlays.json`) and matches them by channel range.
* "My Props" list lets you add props on remote controllers (Falcon, Kulp, LOR PixCon...) and import them from a CSV.
* Saved to `<config dir>/plugin.fpp-PortFinder.json`.

## Install
Unzip so the folder is `/home/fpp/media/plugins/fpp-PortFinder/`, then reload the FPP page.
Menu: **Status/Control -> Port Finder**.
