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

namespace Ifera\ScoreHud\commands;

use Ifera\ScoreHud\ScoreHud;
use Ifera\ScoreHud\ScoreHudSettings;
use Ifera\ScoreHud\session\PlayerManager;
use Ifera\ScoreHud\utils\HelperUtils;
use jackmd\scorefactory\ScoreFactory;
use jackmd\scorefactory\ScoreFactoryException;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;
use pocketmine\plugin\PluginOwnedTrait;
use function strtolower;

class ScoreHudCommand extends Command implements PluginOwned{
	use PluginOwnedTrait;

	public function __construct(ScoreHud $plugin){
		parent::__construct("ascorehud", "Manage your AScoreHud scoreboard", "/ascorehud <on|off|toggle|status|reload|about|help>", ["ash", "scorehud", "sh"]);
		$this->setPermission("ascorehud.command");

		$this->owningPlugin = $plugin;
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): bool{
		if(!$this->testPermission($sender)){
			return true;
		}

		$subCommand = isset($args[0]) ? strtolower($args[0]) : "help";

		if($subCommand === "about"){
			$sender->sendMessage(ScoreHudSettings::PREFIX . "§6A§eScoreHud §av" . $this->owningPlugin->getDescription()->getVersion() . "§a.");
			$sender->sendMessage(ScoreHudSettings::PREFIX . "§7Scoreboard plugin for §bAltay §7(Minecraft Bedrock).");
			$sender->sendMessage(ScoreHudSettings::PREFIX . "§7Rebranded fork maintained by §dAyzmi§7. Original ScoreHud by §dIfera§7.");
			$sender->sendMessage(ScoreHudSettings::PREFIX . "§7Source: §bhttps://github.com/Ayzmi/AScoreHud");

			return true;
		}

		if($subCommand === "help"){
			$sender->sendMessage(ScoreHudSettings::PREFIX . "§6AScoreHud commands:");
			$sender->sendMessage("§e/ascorehud on §7- enable the scoreboard for yourself");
			$sender->sendMessage("§e/ascorehud off §7- disable the scoreboard for yourself");
			$sender->sendMessage("§e/ascorehud toggle §7- switch the scoreboard on or off");
			$sender->sendMessage("§e/ascorehud status §7- show your current setting");
			if($sender->hasPermission("ascorehud.admin")){
				$sender->sendMessage("§e/ascorehud reload §7- reload config.yml and scorehud.yml (admin)");
			}
			$sender->sendMessage("§e/ascorehud about §7- plugin information");
			$sender->sendMessage("§7Aliases: §e/ash§7, §e/scorehud§7, §e/sh");

			return true;
		}

		if($subCommand === "reload"){
			if(!$sender->hasPermission("ascorehud.admin")){
				$sender->sendMessage(ScoreHudSettings::PREFIX . "§cYou do not have permission to do that. Permission: §eascorehud.admin");
			}else{
				$this->owningPlugin->reloadConfigs();
				$sender->sendMessage(ScoreHudSettings::PREFIX . "§aConfiguration reloaded. Scoreboards rebuilt for all online players.");
			}

			return true;
		}

		if(!$sender instanceof Player){
			$sender->sendMessage(ScoreHudSettings::PREFIX . "§cThis sub-command can only be used in-game.");

			return true;
		}

		switch($subCommand){
			case "on":
				if(HelperUtils::isDisabled($sender)){
					if($this->enableScoreboard($sender)){
						$sender->sendMessage(ScoreHudSettings::PREFIX . "§aScoreboard enabled.");
					}
				}else{
					$sender->sendMessage(ScoreHudSettings::PREFIX . "§cThe scoreboard is already enabled for you.");
				}
			break;

			case "off":
				if(!HelperUtils::isDisabled($sender)){
					$this->disableScoreboard($sender);
					$sender->sendMessage(ScoreHudSettings::PREFIX . "§aScoreboard disabled. Use §e/ascorehud on§a to show it again.");
				}else{
					$sender->sendMessage(ScoreHudSettings::PREFIX . "§cThe scoreboard is already disabled for you.");
				}
			break;

			case "toggle":
				if(HelperUtils::isDisabled($sender)){
					if($this->enableScoreboard($sender)){
						$sender->sendMessage(ScoreHudSettings::PREFIX . "§aScoreboard enabled.");
					}
				}else{
					$this->disableScoreboard($sender);
					$sender->sendMessage(ScoreHudSettings::PREFIX . "§aScoreboard disabled.");
				}
			break;

			case "status":
				if(HelperUtils::isDisabled($sender)){
					$sender->sendMessage(ScoreHudSettings::PREFIX . "§cThe scoreboard is disabled for you.");
				}else{
					$sender->sendMessage(ScoreHudSettings::PREFIX . "§aThe scoreboard is enabled for you (§7world: §e" . $sender->getWorld()->getFolderName() . "§a).");
				}
			break;

			default:
				$sender->sendMessage(ScoreHudSettings::PREFIX . "§cUsage: /ascorehud <on|off|toggle|status|reload|about|help>");
			break;
		}

		return true;
	}

	private function enableScoreboard(Player $player): bool{
		$session = PlayerManager::get($player);

		if($session === null){
			$player->sendMessage(ScoreHudSettings::PREFIX . "§cYour player session is not ready yet. Try again in a moment.");

			return false;
		}

		HelperUtils::destroy($player);
		$session->handle();

		return true;
	}

	private function disableScoreboard(Player $player): void{
		try{
			ScoreFactory::removeObjective($player);
		}catch(ScoreFactoryException $exception){
			$this->owningPlugin->getLogger()->debug("Unable to remove the scoreboard objective: " . $exception->getMessage());
		}

		HelperUtils::disable($player);
	}
}
