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

namespace Ifera\ScoreHud\utils;

use Ifera\ScoreHud\ScoreHud;
use Ifera\ScoreHud\ScoreHudSettings;
use jackmd\ConfigUpdater\ConfigUpdater;
use jackmd\scorefactory\ScoreFactory;
use function abs;
use function class_exists;
use function cos;
use function date_default_timezone_set;
use function deg2rad;
use function in_array;
use function sin;
use function preg_match_all;
use function preg_quote;
use function timezone_identifiers_list;

class Utils{

	private static string $REGEX = "";

	/**
	 * Massive shout-out to Cortex/Marshall for this bit of code
	 * used from HRKChat
	 */
	private static function REGEX(): string{
		if(self::$REGEX === ""){
			self::$REGEX = "/(?:" . preg_quote("{") . ")((?:[A-Za-z0-9_\-]{2,})(?:\.[A-Za-z0-9_\-]+)+)(?:" . preg_quote("}") . ")/";
		}

		return self::$REGEX;
	}

	/**
	 * Massive shout-out to Cortex/Marshall for this bit of code
	 * used from HRKChat
	 *
	 * @return string[]
	 */
	public static function resolveTags(string $line): array{
		$tags = [];

		if(preg_match_all(self::REGEX(), $line, $matches)){
			$tags = $matches[1];
		}

		return $tags;
	}

	/**
	 * Checks if the required virions/libraries are present before enabling the plugin.
	 */
	public static function validateVirions(ScoreHud $plugin): bool{
		$requiredVirions = [
			"ScoreFactory"  => ScoreFactory::class,
			"ConfigUpdater" => ConfigUpdater::class
		];

		$return = true;

		foreach($requiredVirions as $name => $class){
			if(!class_exists($class)){
				$plugin->getLogger()->error("Bundled library missing: $name. This phar was built incorrectly. Please download a fresh copy from https://github.com/Ayzmi/AScoreHud/releases.");
				$plugin->getServer()->getPluginManager()->disablePlugin($plugin);
				$return = false;

				break;
			}
		}

		return $return;
	}

	/**
	 * Resolves the compass direction a yaw points to, using the same
	 * convention as Entity::getDirectionVector():
	 * x = -sin(yaw), z = cos(yaw). Yaw 0 faces south (+Z).
	 */
	public static function getFacing(float $yaw): string{
		$x = -sin(deg2rad($yaw));
		$z = cos(deg2rad($yaw));

		if(abs($x) > abs($z)){
			return $x > 0 ? "east" : "west";
		}

		return $z > 0 ? "south" : "north";
	}

	public static function setTimezone(): bool{
		$timezone = ScoreHudSettings::getTimezone();

		if(!in_array($timezone, timezone_identifiers_list(), true)){
			return false;
		}

		return date_default_timezone_set($timezone);
	}
}
