<img align="right" width="auto" height="260" src="meta/ScoreHud.PNG" alt="ScoreHud Banner">

# ScoreHud

[![Latest release](https://img.shields.io/github/v/release/Ayzmi/ScoreHud?label=release)](https://github.com/Ayzmi/ScoreHud/releases/latest)
[![License](https://img.shields.io/github/license/Ayzmi/ScoreHud)](LICENSE)
[![Altay](https://img.shields.io/badge/Altay-5.46%2B-blue)](https://getaltay.org)

Fully customizable, event driven scoreboards for **Minecraft: Bedrock Edition** servers running
[Altay](https://getaltay.org).

This is the Altay fork of [Ifera/ScoreHud](https://github.com/Ifera/ScoreHud), maintained by
[Ayzmi](https://github.com/Ayzmi). It targets the Altay 5.46 API line and is distributed as a single
self-contained phar — no extra library phar, no `libs/` folder, no Poggit build required.

## Features

- Scoreboard that updates on events instead of a repeating task.
- Everything is configurable: title, lines, per-world boards, disabled worlds, timezone.
- Built-in tags for player, world, server, position, health, XP, TPS and time.
- Developer API for adding your own tags from another plugin.
- Works with multiple worlds on one server.

## Requirements

- **Altay 5.46.0 or newer** (`api: [5.46.0]`).
- Tested on **Altay 5.46.1** with Minecraft Bedrock **1.26.70**.

> Do not use the Poggit build on Altay. It targets the PocketMine-MP 4 API and does not bundle the
> Altay version of the ScoreFactory library.

## Installation

1. Download `ScoreHud.phar` from [Releases](https://github.com/Ayzmi/ScoreHud/releases/latest).
2. Put it in the server's `plugins/` folder.
3. Start the server, then stop it again so the default configs are written.
4. Edit `plugins/ScoreHud/config.yml` and `plugins/ScoreHud/scorehud.yml`.
5. Restart the server. `plugins` in the console should list `ScoreHud`.

## Configuration

Minimal `scorehud.yml`:

```yaml
titles:
  flicker: false
  title: "§l§aMy §dServer"

default-board:
  - ""
  - "§dName: §5{scorehud.name}"
  - ""
  - "§bOnline: §a{scorehud.online} §c/ §d{scorehud.max_online}"
  - "§bTPS: §a{scorehud.tps}"
  - ""
  - "§6Welcome!"
```

A board can have up to 15 lines. Per-world boards are configured through `scoreboards` in
`scorehud.yml` after enabling `multi-world.active` in `config.yml`.

### Built-in tags

| Tag | Value |
| --- | --- |
| `{scorehud.name}`, `{scorehud.real_name}` | Player name |
| `{scorehud.display_name}` | Player display name |
| `{scorehud.online}` / `{scorehud.max_online}` | Online players / slot limit |
| `{scorehud.world_player_count}` | Players in the same world |
| `{scorehud.world_name}`, `{scorehud.level_name}` | World display name |
| `{scorehud.world_folder_name}`, `{scorehud.level_folder_name}` | World folder name |
| `{scorehud.x}`, `{scorehud.y}`, `{scorehud.z}` | Player position |
| `{scorehud.health}` / `{scorehud.max_health}` | Health |
| `{scorehud.xp_level}`, `{scorehud.xp_progress}`, `{scorehud.xp_remainder}`, `{scorehud.xp_current_total}` | XP |
| `{scorehud.item_name}` / `{scorehud.item_count}` | Held item |
| `{scorehud.tps}` / `{scorehud.load}` | Server TPS / tick usage |
| `{scorehud.ping}` / `{scorehud.ip}` | Network info |
| `{scorehud.time}` / `{scorehud.date}` | Server time / date |
| `{scorehud.memory_main_thread}`, `{scorehud.memory_total}`, `{scorehud.memory_virtual}`, `{scorehud.memory_heap}`, `{scorehud.memory_global}` | Memory (enable `tag-factory.enable-memory-tags`) |

## Commands and permissions

| Command | Description |
| --- | --- |
| `/scorehud on` | Enable the scoreboard for yourself |
| `/scorehud off` | Disable the scoreboard for yourself |
| `/scorehud about` | Plugin information |
| `/scorehud help` | Command usage |

Alias: `/sh`. Permission: `sh.command.sh` (granted by default).

## Building

Requirements: PHP 8.1+ with the `phar` extension.

```bash
php -d phar.readonly=0 build.php
```

Windows PowerShell:

```powershell
.\build.ps1 -Php "C:\path\to\php.exe"
```

The phar is written to `dist/ScoreHud.phar`. The build bundles the plugin sources and the libraries
in `virions/` (ScoreFactory and ConfigUpdater) into one file, so the result is self-contained.

### Project layout

```
src/                    Plugin sources
resources/              Default config files
virions/ScoreFactory/   Altay fork of the scoreboard library
virions/ConfigUpdater/  Config migration library
build.php               Phar builder
.github/workflows/      CI build and tagged releases
```

## Releases

Pushing a tag that starts with `v` runs the release workflow: it builds `ScoreHud.phar` and attaches
it to a new GitHub release.

```bash
git tag v8.1.1
git push origin v8.1.1
```

Update `version` in `plugin.yml` before tagging.

## Developer API

Other plugins can add or update tags through the events in `Ifera\ScoreHud\event`:

- `PlayerTagUpdateEvent`, `PlayerTagsUpdateEvent`
- `ServerTagUpdateEvent`, `ServerTagsUpdateEvent`
- `TagsResolveEvent`

```php
use Ifera\ScoreHud\event\PlayerTagUpdateEvent;
use Ifera\ScoreHud\scoreboard\ScoreTag;

(new PlayerTagUpdateEvent($player, new ScoreTag("myplugin.coins", "150")))->call();
```

Then use `{myplugin.coins}` in `scorehud.yml`. The original
[ScoreHud wiki](https://github.com/Ifera/ScoreHud/wiki) documents the tag system in more detail.

## Credits

ScoreHud was created by [Ifera](https://github.com/Ifera) (formerly JackMD). The Altay port and this
fork are maintained by [Ayzmi](https://github.com/Ayzmi). Thanks to the Altay team for the server
platform and the ScoreFactory port.

## License

Licensed under the **GNU General Public License v3.0**. See [LICENSE](LICENSE).
