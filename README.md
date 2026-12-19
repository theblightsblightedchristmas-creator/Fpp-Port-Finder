# Port Finder for Falcon Player

**Type a prop's name, a port, or a channel, and see exactly which controller and port it is on.**
A plugin for [FPP](https://github.com/FalconChristmas/fpp) 10.x that reads your xLights show files, so anyone helping with the show can answer
"what port is the mega tree on?" in a few seconds, standing at the controller with a phone.

| Find anything | See every port |
|---|---|
| ![Find](docs/img/find.png) | ![Port map](docs/img/map.png) |

| One prop in detail | On your phone |
|---|---|
| ![Details](docs/img/drawer.png) | ![Phone](docs/img/mobile.png) |

## What you get

- **Find:** one search box for prop names, controller names, port numbers (`p10`, `yard 10`, `serial:4`) and channel numbers (`3439`). Filter by controller.
- **Port map:** every controller as a grid of ports, with the props on each port in chain order, how full the port is, and which ports are **free**.
- **Checks:** ports over the pixel limit, nearly full ports, overlapping channels, props with a controller but no port, files that disagree, FPP start channels that differ from xLights.
- **Several strings, handled:** a 16-string tree set to Port 1 shows on Ports 1 to 16 (as xLights does), so its pixels are not wrongly piled onto one port.
- **Offline page:** one HTML file with your whole show in it. Put it on your phone and look up ports in the yard with no Wi-Fi.
- **Print:** a wiring sheet per controller, with free ports listed. Also CSV and JSON export.
- **Correct anything:** fix a port, add a prop that is not in xLights. Your changes survive re-imports.
- **FPP's own ports are automatic:** pixel strings on the BeagleBone or Pi hat outputs and FPP's models are read live, nothing to import.
- Light and dark themes, works with the keyboard (`/` jumps to search), nothing leaves your network.

## Install

You need FPP 10.0 or newer. The plugin is plain PHP and JavaScript, so there is nothing to compile or install.

1. Copy `fpp-PortFinder.zip` to the FPP (for example with SFTP) and unpack it into the plugins folder:
   ```
   cd /home/fpp/media/plugins
   unzip /tmp/fpp-PortFinder.zip
   ```
   You should end up with `/home/fpp/media/plugins/fpp-PortFinder/pluginInfo.json`.
2. Reload the FPP web page. **Status/Control → Port Finder** appears in the menu.

If you host this folder in a Git repository, FPP's Plugin Manager can install it from the `pluginInfo.json` URL instead (fill in `srcURL` first).

## First use

1. In xLights, make sure each model has its **controller** and **port** set, then save.
2. Open Port Finder and drop in `xlights_rgbeffects.xml` from your show folder. Add `xlights_networks.xml` for controller names, IP addresses and port counts. Adding the **Export Models** file (`.xlsx` or `.csv`) fills in exact pixel counts.
3. Search. Done. Details and screenshots of where the files live are in [docs/importing.md](docs/importing.md).

Try it first with the files in [`examples/`](examples/): a made-up four-controller show, plus [`demo_offline.html`](examples/demo_offline.html) which you can open straight from this folder.

## Searching

| Type | Finds |
|---|---|
| `mega tree` | props with those words in the name, type or notes |
| `yard` | everything on the controller called Yard |
| `yard 10` or `yard p10` | what is on Port 10 of Yard |
| `serial:4` | serial/DMX port 4 (fogger, moving heads) |
| `3439` | the prop that owns channel 3439 |
| `ch:2` | channel 2 (small numbers are ports unless you say `ch:`) |
| `ctrl:roof port:3` | the same thing, spelled out |

## Offline page without FPP

```
npm install
node tools/build_offline.js xlights_rgbeffects.xml xlights_networks.xml Export_Models.xlsx -o port-finder.html
```

## How sure can I be?

Port Finder shows what xLights has written down. It cannot see what is physically plugged in. The numbers that are estimates, not facts, are called out in the app:

- Pixel counts for unusual models (cubes, spheres, some custom shapes) are left blank rather than guessed. Import the Export Models file to fill them in.
- Port counts for controllers come from the model name (F16V3 = 16, K32A-B = 32, and so on). You can override them under Data.
- Channel numbers inside a controller (`!Yard:3439`) are shown as that; show-wide channels come from the export or from FPP's model list.

[docs/how-it-works.md](docs/how-it-works.md) explains every rule. If a real xLights file does not import the way you expect, see [docs/troubleshooting.md](docs/troubleshooting.md).

## Development

```
npm install
npm test        # 34 tests: file parsing, port maths, search, checks, the UI in jsdom, api.php over real HTTP (needs php)
```

`lib/core.js` has no DOM and no network, so it is tested directly. `lib/app.js` is the interface, `api.php` stores data in FPP's config folder.
See [CONTRIBUTING.md](CONTRIBUTING.md). Licensed under the [MIT License](LICENSE).
