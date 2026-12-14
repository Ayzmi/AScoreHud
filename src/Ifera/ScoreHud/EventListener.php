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

use Ifera\ScoreHud\event\PlayerTagsUpdateEvent;
use Ifera\ScoreHud\event\PlayerTagUpdateEvent;
use Ifera\ScoreHud\event\ServerTagsUpdateEvent;
use Ifera\ScoreHud\event\ServerTagUpdateEvent;
use Ifera\ScoreHud\scoreboard\ScoreTag;
use Ifera\ScoreHud\session\PlayerManager;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;

class EventListener implements Listener{

	public function __construct(private ScoreHud $plugin){}

	public function onWorldChange(EntityTeleportEvent $event): void{
		$player = $event->getEntity();

		if(!$player instanceof Player){
			return;
		}

		$from = $event->getFrom()->getWorld()->getFolderName();
		$to = $event->getTo()->getWorld()->getFolderName();

		if($from === $to){
			return;
		}

		// EntityTeleportEvent is fired before the player is actually moved.
		// Rebuild the board on the next tick so all world tags are correct.
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player): void{
			if(!$player->isOnline() || !$player->isConnected()){
				return;
			}

			$session = PlayerManager::get($player);

			if($session !== null){
				$session->handle($player->getWorld()->getFolderName());
			}
		}), 1);
	}

	public function onRespawn(PlayerRespawnEvent $event): void{
		$player = $event->getPlayer();

		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player): void{
			if(!$player->isOnline() || !$player->isConnected()){
				return;
			}

			$session = PlayerManager::get($player);

			if($session !== null){
				$session->handle($player->getWorld()->getFolderName());
			}
		}), 1);
	}

	public function onServerTagUpdate(ServerTagUpdateEvent $event): void{
		$this->updateServerTags([$event->getTag()]);
	}

	public function onServerTagsUpdate(ServerTagsUpdateEvent $event): void{
		$this->updateServerTags($event->getTags());
	}

	public function onPlayerTagUpdate(PlayerTagUpdateEvent $event): void{
		$this->updateTags($event->getPlayer(), [$event->getTag()]);
	}

	public function onPlayerTagsUpdate(PlayerTagsUpdateEvent $event): void{
		$this->updateTags($event->getPlayer(), $event->getTags());
	}

	/**
	 * @param ScoreTag[] $tags
	 */
	private function updateServerTags(array $tags): void{
		foreach(PlayerManager::getAll() as $session){
			$this->updateTags($session->getPlayer(), $tags);
		}
	}

	/**
	 * @param ScoreTag[] $newTags
	 */
	private function updateTags(Player $player, array $newTags): void{
		if(!$player->isOnline() || !$player->isConnected()){
			return;
		}

		if(ScoreHudSettings::isInDisabledWorld($player->getWorld()->getFolderName())){
			return;
		}

		$session = PlayerManager::get($player);

		if($session === null){
			return;
		}

		$scoreboard = $session->getScoreboard();

		if($scoreboard === null){
			return;
		}

		$changed = [];

		foreach($newTags as $newTag){
			if(!$newTag instanceof ScoreTag){
				continue;
			}

			$scoreTag = $scoreboard->getTag($newTag->getName());

			if($scoreTag === null){
				continue;
			}

			$scoreTag->setValue($newTag->getValue());
			$changed[] = $scoreTag;
		}

		if($changed === []){
			return;
		}

		if(ScoreHudSettings::isSingleLineUpdateMode()){
			$scoreboard->handleTagUpdates($changed);
		}else{
			$scoreboard->update()->display();
		}
	}
}
