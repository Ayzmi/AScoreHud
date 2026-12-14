<?php
declare(strict_types = 1);

namespace Ifera\ScoreHud\factory\listener;

use Ifera\ScoreHud\event\TagsResolveEvent;
use Ifera\ScoreHud\ScoreHud;
use Ifera\ScoreHud\ScoreHudSettings;
use Ifera\ScoreHud\utils\Utils;
use pocketmine\event\Listener;
use pocketmine\utils\Process;
use function count;
use function date;
use function explode;
use function max;
use function number_format;
use function round;
use function strtolower;

class TagResolveListener implements Listener{

	public function __construct(private ScoreHud $plugin){}

	public function onTagResolve(TagsResolveEvent $event): void{
		$player = $event->getPlayer();
		$tag = $event->getTag();
		$parts = explode('.', $tag->getName(), 2);

		if($parts[0] !== 'scorehud' || count($parts) < 2){
			return;
		}

		$value = "";

		switch($parts[1]){
			case "name":
			case "real_name":
				$value = $player->getName();
			break;

			case "display_name":
				$value = $player->getDisplayName();
			break;

			case "online":
				$value = count($player->getServer()->getOnlinePlayers());
			break;

			case "max_online":
				$value = $player->getServer()->getMaxPlayers();
			break;

			case "item_name":
				$value = $player->getInventory()->getItemInHand()->getName();
			break;

			case "item_count":
				$value = $player->getInventory()->getItemInHand()->getCount();
			break;

			case "x":
				$value = $player->getPosition()->getFloorX();
			break;

			case "y":
				$value = $player->getPosition()->getFloorY();
			break;

			case "z":
				$value = $player->getPosition()->getFloorZ();
			break;

			case "load":
				$value = $player->getServer()->getTickUsage();
			break;

			case "tps":
				$value = $player->getServer()->getTicksPerSecond();
			break;

			case "level_name":
			case "world_name":
				$value = $player->getWorld()->getDisplayName();
			break;

			case "level_folder_name":
			case "world_folder_name":
				$value = $player->getWorld()->getFolderName();
			break;

			case "ip":
				$value = $player->getNetworkSession()->getIp();
			break;

			case "ping":
				$value = $player->getNetworkSession()->getPing() ?? 0;
			break;

			case "health":
				$value = $player->getHealth();
			break;

			case "max_health":
				$value = $player->getMaxHealth();
			break;

			case "health_percent":
				$maxHealth = $player->getMaxHealth();
				$value = $maxHealth > 0 ? (int) round(($player->getHealth() / $maxHealth) * 100) : 0;
			break;

			case "food":
				$value = $player->getHungerManager()->getFood();
			break;

			case "max_food":
				$value = $player->getHungerManager()->getMaxFood();
			break;

			case "gamemode":
				$value = strtolower($player->getGamemode()->name);
			break;

			case "facing":
				$value = Utils::getFacing($player->getLocation()->getYaw());
			break;

			case "chunk_x":
				$value = $player->getPosition()->getFloorX() >> 4;
			break;

			case "chunk_z":
				$value = $player->getPosition()->getFloorZ() >> 4;
			break;

			case "xp_level":
				$value = $player->getXpManager()->getXpLevel();
			break;

			case "xp_progress":
				$value = $player->getXpManager()->getXpProgress();
			break;

			case "xp_remainder":
				$value = $player->getXpManager()->getRemainderXp();
			break;

			case "xp_current_total":
				$value = $player->getXpManager()->getCurrentTotalXp();
			break;

			case "time":
				$value = date(ScoreHudSettings::getTimeFormat());
			break;

			case "date":
				$value = date(ScoreHudSettings::getDateFormat());
			break;

			case "world_player_count":
				$value = count($player->getWorld()->getPlayers());
			break;

			case "memory_main_thread":
			case "memory_total":
			case "memory_virtual":
			case "memory_heap":
			case "memory_global":
				if(ScoreHudSettings::areMemoryTagsEnabled()){
					$value = $this->resolveMemoryTag($parts[1]);
				}
			break;
		}

		$tag->setValue((string) $value);
	}

	private function resolveMemoryTag(string $tag): string{
		$realUsage = Process::getRealMemoryUsage();
		$advancedUsage = Process::getAdvancedMemoryUsage();

		$globalMemory = "MAX";
		$globalLimit = (float) $this->plugin->getServer()->getConfigGroup()->getProperty("memory.global-limit");

		if($globalLimit > 0){
			$globalMemory = number_format(round($globalLimit, 2), 2) . " MB";
		}

		return match($tag){
			"memory_main_thread" => number_format(round(($advancedUsage[0] / 1024) / 1024, 2), 2) . " MB",
			"memory_total" => number_format(round(($advancedUsage[1] / 1024) / 1024, 2), 2) . " MB",
			"memory_virtual" => number_format(round(($advancedUsage[2] / 1024) / 1024, 2), 2) . " MB",
			"memory_heap" => number_format(round(($realUsage[0] / 1024) / 1024, 2), 2) . " MB",
			"memory_global" => $globalMemory,
			default => "0 MB"
		};
	}
}
