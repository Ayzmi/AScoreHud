<?php
declare(strict_types = 1);

namespace Ifera\ScoreHud\factory\listener;

use Ifera\ScoreHud\event\PlayerTagsUpdateEvent;
use Ifera\ScoreHud\event\PlayerTagUpdateEvent;
use Ifera\ScoreHud\event\ServerTagUpdateEvent;
use Ifera\ScoreHud\scoreboard\ScoreTag;
use Ifera\ScoreHud\ScoreHud;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityRegainHealthEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerExperienceChangeEvent;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\World;
use function count;

class FactoryListener implements Listener{

	/** @var array<string, true> */
	private array $pendingHealthUpdates = [];
	/** @var array<string, true> */
	private array $pendingXpUpdates = [];

	public function __construct(private ScoreHud $plugin){}

	public function onJoin(PlayerJoinEvent $event): void{
		$player = $event->getPlayer();

		$this->updateOnlineCount();
		$this->updateWorldCount($player->getWorld());
	}

	public function onQuit(PlayerQuitEvent $event): void{
		$world = $event->getPlayer()->getWorld();

		// PlayerQuitEvent is fired before the player is removed from the world.
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($world): void{
			$this->updateOnlineCount();
			$this->updateWorldCount($world);
		}), 1);
	}

	public function onDamage(EntityDamageEvent $event): void{
		$player = $event->getEntity();

		if(!$player instanceof Player){
			return;
		}

		$this->scheduleHealthUpdate($player);
	}

	public function onRegainHealth(EntityRegainHealthEvent $event): void{
		$player = $event->getEntity();

		if(!$player instanceof Player){
			return;
		}

		$this->scheduleHealthUpdate($player);
	}

	public function onExperienceChange(PlayerExperienceChangeEvent $event): void{
		$player = $event->getEntity();

		if(!$player instanceof Player){
			return;
		}

		$this->scheduleXpUpdate($player);
	}

	public function onMove(PlayerMoveEvent $event): void{
		$from = $event->getFrom();
		$to = $event->getTo();

		if($from->getFloorX() === $to->getFloorX() && $from->getFloorY() === $to->getFloorY() && $from->getFloorZ() === $to->getFloorZ()){
			return;
		}

		$player = $event->getPlayer();

		(new PlayerTagsUpdateEvent($player, [
			new ScoreTag("scorehud.x", (string) $to->getFloorX()),
			new ScoreTag("scorehud.y", (string) $to->getFloorY()),
			new ScoreTag("scorehud.z", (string) $to->getFloorZ())
		]))->call();
	}

	public function onTeleport(EntityTeleportEvent $event): void{
		$player = $event->getEntity();

		if(!$player instanceof Player){
			return;
		}

		$fromWorld = $event->getFrom()->getWorld();
		$toWorld = $event->getTo()->getWorld();

		(new PlayerTagsUpdateEvent($player, [
			new ScoreTag("scorehud.level_name", $toWorld->getDisplayName()),
			new ScoreTag("scorehud.world_name", $toWorld->getDisplayName()),
			new ScoreTag("scorehud.level_folder_name", $toWorld->getFolderName()),
			new ScoreTag("scorehud.world_folder_name", $toWorld->getFolderName())
		]))->call();

		if($fromWorld->getFolderName() === $toWorld->getFolderName()){
			return;
		}

		// EntityTeleportEvent runs before the player is moved. Update both
		// world counts on the next tick, when getPlayers() is accurate.
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($fromWorld, $toWorld): void{
			$this->updateWorldCount($fromWorld);
			$this->updateWorldCount($toWorld);
		}), 1);
	}

	public function onItemHeld(PlayerItemHeldEvent $event): void{
		$player = $event->getPlayer();
		$item = $event->getItem();

		(new PlayerTagsUpdateEvent($player, [
			new ScoreTag("scorehud.item_name", $item->getName()),
			new ScoreTag("scorehud.item_count", (string) $item->getCount())
		]))->call();
	}

	private function updateHealth(Player $player): void{
		(new PlayerTagsUpdateEvent($player, [
			new ScoreTag("scorehud.health", (string) $player->getHealth()),
			new ScoreTag("scorehud.max_health", (string) $player->getMaxHealth())
		]))->call();
	}

	/**
	 * Damage and healing events fire before the health value is changed.
	 * Update on the next tick and coalesce multiple events for one player.
	 */
	private function scheduleHealthUpdate(Player $player): void{
		$uuid = $player->getUniqueId()->toString();

		if(isset($this->pendingHealthUpdates[$uuid])){
			return;
		}

		$this->pendingHealthUpdates[$uuid] = true;

		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $uuid): void{
			unset($this->pendingHealthUpdates[$uuid]);

			if($player->isOnline()){
				$this->updateHealth($player);
			}
		}), 1);
	}

	/**
	 * Experience events fire before the new level is applied as well.
	 */
	private function scheduleXpUpdate(Player $player): void{
		$uuid = $player->getUniqueId()->toString();

		if(isset($this->pendingXpUpdates[$uuid])){
			return;
		}

		$this->pendingXpUpdates[$uuid] = true;

		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $uuid): void{
			unset($this->pendingXpUpdates[$uuid]);

			if(!$player->isOnline()){
				return;
			}

			(new PlayerTagsUpdateEvent($player, [
				new ScoreTag("scorehud.xp_level", (string) $player->getXpManager()->getXpLevel()),
				new ScoreTag("scorehud.xp_progress", (string) $player->getXpManager()->getXpProgress()),
				new ScoreTag("scorehud.xp_remainder", (string) $player->getXpManager()->getRemainderXp()),
				new ScoreTag("scorehud.xp_current_total", (string) $player->getXpManager()->getCurrentTotalXp())
			]))->call();
		}), 1);
	}

	private function updateOnlineCount(): void{
		(new ServerTagUpdateEvent(new ScoreTag("scorehud.online", (string) count($this->plugin->getServer()->getOnlinePlayers()))))->call();
	}

	private function updateWorldCount(World $world): void{
		$count = count($world->getPlayers());

		foreach($world->getPlayers() as $player){
			(new PlayerTagUpdateEvent($player, new ScoreTag("scorehud.world_player_count", (string) $count)))->call();
		}
	}
}
