<?php
declare(strict_types = 1);

namespace Ifera\ScoreHud\factory;

use Ifera\ScoreHud\event\PlayerTagsUpdateEvent;
use Ifera\ScoreHud\event\ServerTagsUpdateEvent;
use Ifera\ScoreHud\factory\listener\FactoryListener;
use Ifera\ScoreHud\factory\listener\TagResolveListener;
use Ifera\ScoreHud\scoreboard\ScoreTag;
use Ifera\ScoreHud\ScoreHud;
use Ifera\ScoreHud\ScoreHudSettings;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Process;
use function count;
use function date;
use function number_format;
use function round;

class TagsFactory{

	public static function init(ScoreHud $plugin): void{
		$server = $plugin->getServer();

		$server->getPluginManager()->registerEvents(new FactoryListener($plugin), $plugin);
		$server->getPluginManager()->registerEvents(new TagResolveListener($plugin), $plugin);

		$task = new ClosureTask(function() use ($plugin): void{
			$server = $plugin->getServer();

			foreach($server->getOnlinePlayers() as $player){
				$hunger = $player->getHungerManager();

				(new PlayerTagsUpdateEvent($player, [
					new ScoreTag("scorehud.ping", (string) ($player->getNetworkSession()->getPing() ?? 0)),
					new ScoreTag("scorehud.food", (string) $hunger->getFood()),
					new ScoreTag("scorehud.max_food", (string) $hunger->getMaxFood())
				]))->call();
			}

			$serverTags = [
				new ScoreTag("scorehud.online", (string) count($server->getOnlinePlayers())),
				new ScoreTag("scorehud.max_online", (string) $server->getMaxPlayers()),
				new ScoreTag("scorehud.load", (string) $server->getTickUsage()),
				new ScoreTag("scorehud.tps", (string) $server->getTicksPerSecond()),
				new ScoreTag("scorehud.time", date(ScoreHudSettings::getTimeFormat())),
				new ScoreTag("scorehud.date", date(ScoreHudSettings::getDateFormat()))
			];

			if(ScoreHudSettings::areMemoryTagsEnabled()){
				$realUsage = Process::getRealMemoryUsage();
				$advancedUsage = Process::getAdvancedMemoryUsage();

				$globalMemory = "MAX";
				$globalLimit = (float) $server->getConfigGroup()->getProperty("memory.global-limit");

				if($globalLimit > 0){
					$globalMemory = number_format(round($globalLimit, 2), 2) . " MB";
				}

				$serverTags[] = new ScoreTag("scorehud.memory_main_thread", number_format(round(($advancedUsage[0] / 1024) / 1024, 2), 2) . " MB");
				$serverTags[] = new ScoreTag("scorehud.memory_total", number_format(round(($advancedUsage[1] / 1024) / 1024, 2), 2) . " MB");
				$serverTags[] = new ScoreTag("scorehud.memory_virtual", number_format(round(($advancedUsage[2] / 1024) / 1024, 2), 2) . " MB");
				$serverTags[] = new ScoreTag("scorehud.memory_heap", number_format(round(($realUsage[0] / 1024) / 1024, 2), 2) . " MB");
				$serverTags[] = new ScoreTag("scorehud.memory_global", $globalMemory);
			}

			(new ServerTagsUpdateEvent($serverTags))->call();
		});

		$plugin->getScheduler()->scheduleRepeatingTask($task, ScoreHudSettings::getTagFactoryUpdatePeriod() * 20);
		$plugin->getLogger()->info("Built-in tag factory enabled (update period: " . ScoreHudSettings::getTagFactoryUpdatePeriod() . "s).");
	}
}
