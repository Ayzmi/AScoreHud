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

use Ifera\ScoreHud\commands\ScoreHudCommand;
use Ifera\ScoreHud\factory\TagsFactory;
use Ifera\ScoreHud\session\PlayerManager;
use Ifera\ScoreHud\session\PlayerSessionHandler;
use Ifera\ScoreHud\task\ScoreUpdateTitleTask;
use Ifera\ScoreHud\utils\HelperUtils;
use Ifera\ScoreHud\utils\TitleUtils;
use Ifera\ScoreHud\utils\Utils;
use jackmd\ConfigUpdater\ConfigUpdater;
use jackmd\scorefactory\ScoreFactory;
use jackmd\scorefactory\ScoreFactoryException;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;
use pocketmine\utils\SingletonTrait;
use function copy;
use function count;
use function file_exists;
use function is_array;
use function is_dir;
use function mkdir;

class ScoreHud extends PluginBase{
	use SingletonTrait;

	private const CONFIG_VERSION = 11;
	private const SCOREHUD_VERSION = 3;

	private ?Config $scoreConfig = null;

	/**
	 * @return ScoreHud|null
	 */
	public static function getInstance(): ?ScoreHud{
		return self::$instance;
	}

	public function onLoad(): void{
		self::setInstance($this);
	}

	public function onEnable(): void{
		if($this->getServer()->getPluginManager()->getPlugin("ScoreHud") !== null){
			$this->getLogger()->error("ScoreHud is still installed. Remove ScoreHud.phar from the plugins folder before using AScoreHud.");
			$this->getServer()->getPluginManager()->disablePlugin($this);

			return;
		}

		$this->migrateLegacyConfigs();
		$this->loadConfigs();

		if(!Utils::validateVirions($this)){
			return;
		}

		ScoreHudSettings::init($this);
		$this->validateConfigs();

		if(!$this->canLoad()){
			return;
		}

		if(ScoreHudSettings::isTimezoneChanged()){
			if(Utils::setTimezone()){
				$this->getLogger()->notice("Server timezone set to " . ScoreHudSettings::getTimezone() . ".");
			}else{
				$this->getLogger()->error("Unable to set timezone. Invalid timezone: " . ScoreHudSettings::getTimezone() . ", provided under 'time.zone' in config.yml.");
			}
		}

		if(ScoreHudSettings::areFlickeringTitlesEnabled()){
			$period = ScoreHudSettings::getFlickerRate();
			$this->getScheduler()->scheduleRepeatingTask(new ScoreUpdateTitleTask($this), $period);
			$this->getLogger()->info("Flickering scoreboard titles enabled (period: " . ($period / 20) . "s).");
		}

		$this->getServer()->getPluginManager()->registerEvents(new PlayerSessionHandler(), $this);
		$this->getServer()->getPluginManager()->registerEvents(new EventListener($this), $this);

		$this->getServer()->getCommandMap()->register("ascorehud", new ScoreHudCommand($this));

		if(ScoreHudSettings::isTagFactoryEnabled()){
			TagsFactory::init($this);
		}else{
			$this->getLogger()->notice("Built-in tag factory is disabled. Only tags supplied by other plugins will be shown.");
		}

		$this->getLogger()->info("AScoreHud v" . $this->getDescription()->getVersion() . " enabled on " . $this->getServer()->getName() . " " . $this->getServer()->getPocketMineVersion() . " (API " . $this->getServer()->getApiVersion() . ", Minecraft " . $this->getServer()->getVersion() . ").");
	}

	public function onDisable(): void{
		PlayerManager::destroyAll();
		HelperUtils::reset();
		ScoreHudSettings::destroy();

		$this->scoreConfig = null;
		self::$instance = null;
	}

	/**
	 * Copy config files from the old ScoreHud data folder when a server is
	 * upgrading to the AScoreHud name.
	 */
	private function migrateLegacyConfigs(): void{
		$newPath = $this->getDataFolder();
		$basePath = $this->getServer()->getDataPath();
		$legacyPaths = [
			$basePath . "plugin_data" . DIRECTORY_SEPARATOR . "ScoreHud" . DIRECTORY_SEPARATOR,
			$basePath . "plugins" . DIRECTORY_SEPARATOR . "ScoreHud" . DIRECTORY_SEPARATOR
		];

		if(!is_dir($newPath)){
			@mkdir($newPath, 0777, true);
		}

		foreach($legacyPaths as $legacyPath){
			if($legacyPath === $newPath || !is_dir($legacyPath)){
				continue;
			}

			foreach(["config.yml", "scorehud.yml"] as $fileName){
				$source = $legacyPath . $fileName;
				$target = $newPath . $fileName;

				if(!file_exists($source) || file_exists($target)){
					continue;
				}

				if(copy($source, $target)){
					$this->getLogger()->info("Migrated $fileName from the old ScoreHud data folder.");
				}
			}
		}
	}

	private function loadConfigs(): void{
		$this->saveDefaultConfig();
		$this->saveResource("scorehud.yml");
		$this->scoreConfig = new Config($this->getDataFolder() . "scorehud.yml", Config::YAML);
	}

	private function validateConfigs(): void{
		$updated = false;

		if(ConfigUpdater::checkUpdate($this, $this->getConfig(), "config-version", self::CONFIG_VERSION)){
			$updated = true;
			$this->reloadConfig();
		}

		if(ConfigUpdater::checkUpdate($this, $this->scoreConfig, "scorehud-version", self::SCOREHUD_VERSION)){
			$updated = true;
			$this->scoreConfig = new Config($this->getDataFolder() . "scorehud.yml", Config::YAML);
		}

		if($updated){
			ScoreHudSettings::destroy();
			ScoreHudSettings::init($this);
		}
	}

	private function canLoad(): bool{
		$load = true;
		$errors = [];
		$defaultBoard = ScoreHudSettings::getDefaultBoard();

		if(!ScoreHudSettings::isMultiWorld() && $defaultBoard === []){
			$load = false;
			$errors[] = "Please set the lines under 'default-board' properly, in scorehud.yml.";
		}

		if(ScoreHudSettings::useDefaultBoard() && $defaultBoard === []){
			$load = false;
			$errors[] = "Please set the lines under 'default-board' properly, in scorehud.yml.";
		}

		if(ScoreHudSettings::areFlickeringTitlesEnabled() && ScoreHudSettings::getTitles() === []){
			$load = false;
			$errors[] = "Please set the lines under 'titles.lines' properly, in scorehud.yml.";
		}

		if(!is_array($this->getConfig()->get("disabled-worlds", []))){
			$load = false;
			$errors[] = "The 'disabled-worlds' key in config.yml must be of the type array. Please set it properly.";
		}

		if($load && ScoreHudSettings::isMultiWorld() && !ScoreHudSettings::useDefaultBoard() && ScoreHudSettings::getScoreboards() === []){
			$this->getLogger()->warning("Multi-world mode is enabled but 'scoreboards' in scorehud.yml is empty. Players will not see a scoreboard.");
		}

		if(!$load){
			foreach($errors as $error){
				$this->getLogger()->error($error);
			}

			$this->getServer()->getPluginManager()->disablePlugin($this);
		}

		return $load;
	}

	/**
	 * Reloads config.yml and scorehud.yml from disk and rebuilds the
	 * scoreboard of every online player, without restarting the server.
	 * Note: task periods (tag factory update period, flickering titles)
	 * still use the values from startup.
	 */
	public function reloadConfigs(): void{
		$this->reloadConfig();
		$this->scoreConfig = new Config($this->getDataFolder() . "scorehud.yml", Config::YAML);

		ScoreHudSettings::destroy();
		ScoreHudSettings::init($this);

		foreach(PlayerManager::getAll() as $session){
			$session->handle();
		}

		$this->getLogger()->info("AScoreHud configuration reloaded (" . count(PlayerManager::getAll()) . " player board(s) rebuilt).");
	}

	public function getScoreConfig(): Config{
		if($this->scoreConfig === null){
			throw new \LogicException("scorehud.yml has not been loaded yet.");
		}

		return $this->scoreConfig;
	}

	public function setScore(Player $player, bool $calledFromTask): void{
		if(!$player->isOnline() || !$player->isConnected()){
			return;
		}

		if(HelperUtils::isDisabled($player) || ScoreHudSettings::isInDisabledWorld($player->getWorld()->getFolderName())){
			try{
				ScoreFactory::removeObjective($player);
			}catch(ScoreFactoryException $exception){
				$this->getLogger()->debug("Unable to remove the scoreboard objective: " . $exception->getMessage());
			}

			return;
		}

		try{
			ScoreFactory::setObjective($player, TitleUtils::getTitle($calledFromTask));
			ScoreFactory::sendObjective($player);
		}catch(ScoreFactoryException $exception){
			$this->getLogger()->debug("Unable to send scoreboard objective to " . $player->getName() . ": " . $exception->getMessage());
		}
	}
}
