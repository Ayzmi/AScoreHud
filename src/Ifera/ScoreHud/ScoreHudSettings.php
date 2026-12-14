<?php
declare(strict_types = 1);

/**
 *     _____                    _   _           _
 *    /  ___|                  | | | |         | |
 *    \ `--.  ___ ___  _ __ ___| |_| |_   _  __| |
 *     `--. \/ __/ _ \| '__/ _ \  _  | | | |/ _` |
 *    /\__/ / (_| (_) | | |  __/ | | | |_| | (_| |
 *    \____/ \___\___/|_|  \___\_| |_/\__,_|\__,_|
 *
 * ScoreHud, a Scoreboard plugin for PocketMine-MP
 * Copyright (c) 2020 Ifera  < https://github.com/Ifera >
 *
 * Discord: Ifera#3717
 * Twitter: ifera_tr
 *
 * This software is distributed under "GNU General Public License v3.0".
 * This license allows you to use it and/or modify it but you are not at
 * all allowed to sell this plugin at any cost. If found doing so the
 * necessary action required would be taken.
 *
 * ScoreHud is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License v3.0 for more details.
 *
 * You should have received a copy of the GNU General Public License v3.0
 * along with this program. If not, see
 * <https://opensource.org/licenses/GPL-3.0>.
 * ------------------------------------------------------------------------
 */

namespace Ifera\ScoreHud;

use pocketmine\utils\Config;
use function array_slice;
use function in_array;
use function is_array;
use function is_scalar;
use function is_string;
use function max;
use function strtolower;

class ScoreHudSettings{

	public const PREFIX = "§8[§l§6A§eS§r§8]§r ";

	private static ?ScoreHud $plugin = null;
	private static ?Config $config = null;
	private static ?Config $scorehud = null;

	private function __construct(){}

	public static function init(ScoreHud $plugin): void{
		self::$plugin = $plugin;
		self::$config = $plugin->getConfig();
		self::$scorehud = $plugin->getScoreConfig();
	}

	public static function destroy(): void{
		self::$plugin = null;
		self::$config = null;
		self::$scorehud = null;
	}

	/*
	 * Settings from config.yml
	 */

	public static function getLineUpdateMode(): string{
		$mode = strtolower((string) self::$config?->getNested("line-update-mode", "single"));

		return $mode === "complete" ? "complete" : "single";
	}

	public static function isSingleLineUpdateMode(): bool{
		return self::getLineUpdateMode() === "single";
	}

	public static function isTagFactoryEnabled(): bool{
		return (bool) self::$config?->getNested("tag-factory.enable", true);
	}

	public static function getTagFactoryUpdatePeriod(): int{
		return max(1, (int) self::$config?->getNested("tag-factory.update-period", 5));
	}

	public static function areMemoryTagsEnabled(): bool{
		return (bool) self::$config?->getNested("tag-factory.enable-memory-tags", false);
	}

	public static function isMultiWorld(): bool{
		return (bool) self::$config?->getNested("multi-world.active", false);
	}

	/**
	 * If multi world support is enabled and scoreboard for a world is not found then
	 * check whether the user allows for using the default scoreboard instead.
	 */
	public static function useDefaultBoard(): bool{
		return self::isMultiWorld() && (bool) self::$config?->getNested("multi-world.use-default", false);
	}

	/**
	 * @return string[]
	 */
	public static function getDisabledWorlds(): array{
		$worlds = self::$config?->get("disabled-worlds", []);

		if(!is_array($worlds)){
			return [];
		}

		$result = [];

		foreach($worlds as $world){
			if(is_string($world) && $world !== ""){
				$result[] = $world;
			}
		}

		return $result;
	}

	public static function isInDisabledWorld(string $world): bool{
		return in_array($world, self::getDisabledWorlds(), true);
	}

	public static function isTimezoneChanged(): bool{
		$zone = self::$config?->getNested("time.zone", false);

		return is_string($zone) && $zone !== "" && $zone !== "false";
	}

	public static function getTimezone(): string{
		$zone = self::$config?->getNested("time.zone", "UTC");

		return is_string($zone) && $zone !== "" ? $zone : "UTC";
	}

	public static function getTimeFormat(): string{
		$format = self::$config?->getNested("time.format.time", "H:i:s");

		return is_string($format) && $format !== "" ? $format : "H:i:s";
	}

	public static function getDateFormat(): string{
		$format = self::$config?->getNested("time.format.date", "d-m-Y");

		return is_string($format) && $format !== "" ? $format : "d-m-Y";
	}

	/*
	 * Settings from scorehud.yml
	 */

	public static function areFlickeringTitlesEnabled(): bool{
		return (bool) self::$scorehud?->getNested("titles.flicker", false);
	}

	public static function getFlickerRate(): int{
		return max(1, (int) self::$scorehud?->getNested("titles.period", 5)) * 20;
	}

	/**
	 * @return string[]
	 */
	public static function getTitles(): array{
		$titles = self::$scorehud?->getNested("titles.lines", []);

		if(!is_array($titles)){
			return [];
		}

		$result = [];

		foreach($titles as $title){
			if(is_string($title) && $title !== ""){
				$result[] = $title;
			}
		}

		return $result;
	}

	public static function getTitle(): string{
		$title = self::$scorehud?->getNested("titles.title", "§l§aServer §dName");

		return is_string($title) && $title !== "" ? $title : "§l§aServer §dName";
	}

	/**
	 * @return string[]
	 */
	public static function getDefaultBoard(): array{
		$board = self::$scorehud?->get("default-board", []);

		if(!is_array($board)){
			return [];
		}

		return self::normalizeLines($board);
	}

	/**
	 * Will return an array indexed by world name with their score lines.
	 */
	public static function getScoreboards(): array{
		$boards = self::$scorehud?->get("scoreboards", []);

		return is_array($boards) ? $boards : [];
	}

	/**
	 * @return string[]
	 */
	public static function getScoreboard(string $world): array{
		$boards = self::getScoreboards();
		$board = $boards[$world] ?? null;

		if(!is_array($board)){
			return [];
		}

		$lines = $board["lines"] ?? [];

		if(!is_array($lines)){
			return [];
		}

		return self::normalizeLines($lines);
	}

	public static function worldExists(string $world): bool{
		return self::getScoreboard($world) !== [];
	}

	/**
	 * Scoreboards can only display 15 lines. Normalise the values and
	 * silently drop anything that is not a string.
	 *
	 * @param mixed[] $lines
	 * @return string[]
	 */
	public static function normalizeLines(array $lines): array{
		$result = [];

		foreach($lines as $line){
			if(is_scalar($line)){
				$result[] = (string) $line;
			}
		}

		return array_slice($result, 0, 15);
	}
}
