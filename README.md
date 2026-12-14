<img align="right" width="auto" height="240" src="meta/AScoreHud.PNG" alt="AScoreHud scoreboard preview">

# AScoreHud

[![Latest release](https://img.shields.io/github/v/release/Ayzmi/ScoreHud?label=release)](https://github.com/Ayzmi/ScoreHud/releases/latest)
[![License](https://img.shields.io/github/license/Ayzmi/ScoreHud)](LICENSE)
[![Altay](https://img.shields.io/badge/Altay-5.46%2B-blue)](https://getaltay.org)
[![Minecraft](https://img.shields.io/badge/Minecraft-Bedrock-green)](https://www.minecraft.net)

**AScoreHud** is a rebranded, Altay-focused fork of the PocketMine-MP plugin
[ScoreHud](https://github.com/Ifera/ScoreHud). It keeps the event-driven scoreboard system and the
original developer API, while adding Altay compatibility, safer updates, cleaner logging and a
self-contained phar that players can install in one step.

> **Original project:** ScoreHud was created by [Ifera](https://github.com/Ifera) (JackMD).
> AScoreHud is maintained by [Ayzmi](https://github.com/Ayzmi). The original authors and license are
> credited below.

## Features

- Event-driven scoreboards instead of a permanent repeating refresh task.
- Fully configurable title, lines, per-world boards and disabled worlds.
- Built-in tags for player, world, server, position, health, XP, TPS, time and memory.
- Batch tag updates, so several tags on one line are sent in one update.
- Automatic board rebuild after teleporting or respawning.
- Developer API for adding tags from other plugins.
- Automatic migration of `config.yml` and `scorehud.yml` from the old `ScoreHud` data folder.
- One self-contained `AScoreHud.phar` — no `libs/` folder and no Poggit build required.

## Requirements

- **Altay 5.46.0 or newer** (`api: [5.46.0]`).
- Tested on **Altay 5.46.1** with Minecraft Bedrock **1.26.70**.
- PHP 8.1+ (bundled with Altay).

> Do not install the old Poggit build of ScoreHud on Altay. It targets the PocketMine-MP 4 API and
> does not bundle the Altay version of the ScoreFactory library.

## Installation

1. Download `AScoreHud.phar` from [Releases](https://github.com/Ayzmi/ScoreHud/releases/latest).
2. Put it in the server's `plugins/` folder.
3. Remove any old `ScoreHud.phar` so two scoreboard plugins do not fight over the same objective.
4. Start the server once, then stop it again so the default configs are written.
5. Edit `plugin_data/AScoreHud/config.yml` and `plugin_data/AScoreHud/scorehud.yml`
   (on older builds the folder may be `plugins/AScoreHud/`).
6. Restart the server. `plugins` in the console should list `AScoreHud`.

### Upgrading from ScoreHud

On first start AScoreHud copies `config.yml` and `scorehud.yml` from the old `ScoreHud` data folder
when the new files do not exist yet. Your boards and tags keep working. The plugin name, command and
phar are new, so remove the old phar afterwards.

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
| `/ascorehud on` | Enable the scoreboard for yourself |
| `/ascorehud off` | Disable the scoreboard for yourself |
| `/ascorehud status` | Show whether the scoreboard is enabled |
| `/ascorehud about` | Plugin information |
| `/ascorehud help` | Command usage |

Aliases: `/ash`, `/scorehud`, `/sh`. Permission: `ascorehud.command` (granted by default).

## Building

Requirements: PHP 8.1+ with the `phar` extension.

```bash
php -d phar.readonly=0 build.php
```

Windows PowerShell:

```powershell
.\build.ps1 -Php "C:\path\to\php.exe"
```

The phar is written to `dist/AScoreHud.phar`, together with `dist/AScoreHud.phar.sha256`.
The build bundles the plugin sources and the vendored libraries in `virions/` (ScoreFactory and
ConfigUpdater) into one file, so the result is self-contained.

### Project layout

```
src/                    Plugin sources (namespace kept as Ifera\ScoreHud for API compatibility)
resources/              Default config files
virions/ScoreFactory/   Altay fork of the scoreboard library
virions/ConfigUpdater/  Config migration library
build.php               Phar builder
.github/workflows/      CI build and tagged releases
changelogs/             Release notes used by the release workflow
```

## Releases

Pushing a tag that starts with `v` runs the release workflow: it lints the sources, builds
`AScoreHud.phar`, verifies its SHA-256 checksum and attaches both files to a GitHub release.

```bash
git tag v9.0.0
git push origin v9.0.0
```

Update `version` in `plugin.yml` and add `changelogs/<version>.md` before tagging.

## Developer API

The namespace and event classes are intentionally unchanged so existing ScoreHud integrations keep
working. Other plugins can add or update tags through the events in `Ifera\ScoreHud\event`:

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

## Troubleshooting

- **The board is empty:** make sure you are running Altay, not PocketMine-MP, and that the phar was
  downloaded from this repository's Releases page.
- **No board in one world:** check `disabled-worlds` in `config.yml` and, when multi-world mode is
  enabled, that the world folder name exists under `scoreboards` in `scorehud.yml`.
- **Tags show as `{scorehud.xxx}`:** the tag factory may be disabled, or the tag name is wrong.
  Check the console for the `AScoreHud` startup messages and any configuration warnings.
- **Old ScoreHud still active:** remove `ScoreHud.phar` from `plugins/` before using AScoreHud.

## Credits

- **Original ScoreHud:** [Ifera](https://github.com/Ifera) (formerly JackMD) — plugin concept,
  codebase and tag system.
- **Altay port, rebrand and maintenance:** [Ayzmi](https://github.com/Ayzmi).
- **ScoreFactory:** JackMD and TwistedAsylumMC, with the Altay fork maintained by the Altay team.
- **ConfigUpdater:** Ifera.
- **Altay:** the server platform and its network API.

## License

Licensed under the **GNU General Public License v3.0**. See [LICENSE](LICENSE).
