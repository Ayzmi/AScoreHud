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

namespace Ifera\ScoreHud\session;

use Ifera\ScoreHud\scoreboard\Scoreboard;
use Ifera\ScoreHud\scoreboard\ScoreboardHelper;
use Ifera\ScoreHud\ScoreHud;
use Ifera\ScoreHud\ScoreHudSettings;
use Ifera\ScoreHud\utils\HelperUtils;
use jackmd\scorefactory\ScoreFactory;
use jackmd\scorefactory\ScoreFactoryException;
use pocketmine\player\Player;

class PlayerSession{

	private ScoreHud $plugin;
	private ?Scoreboard $scoreboard = null;
	private ?string $world = null;

	public function __construct(private Player $player){
		$this->plugin = ScoreHud::getInstance();
	}

	public function getPlayer(): Player{
		return $this->player;
	}

	public function getScoreboard(): ?Scoreboard{
		return $this->scoreboard;
	}

	public function setScoreboard(Scoreboard $scoreboard): void{
		$this->scoreboard = $scoreboard;
	}

	public function getWorld(): ?string{
		return $this->world;
	}

	public function handle(?string $world = null, bool $calledFromTask = false): void{
		$player = $this->player;

		if(!$player->isOnline() || !$player->isConnected() || HelperUtils::isDisabled($player)){
			return;
		}

		$world = $world ?? $player->getWorld()->getFolderName();

		// Remove the board when the player enters a disabled world.
		if(ScoreHudSettings::isInDisabledWorld($world)){
			if($this->scoreboard !== null || $this->world !== null){
				$this->removeObjective();
			}

			$this->scoreboard = null;
			$this->world = null;

			return;
		}

		// Check for a per-world board first.
		if(ScoreHudSettings::isMultiWorld() && ScoreHudSettings::worldExists($world)){
			if($calledFromTask && $this->scoreboard !== null && $this->world === $world){
				$this->plugin->setScore($player, true);
				$this->scoreboard->display();

				return;
			}

			$this->plugin->setScore($player, $calledFromTask);

			$scoreboard = ScoreboardHelper::create($this, $world);
			$scoreboard->update()->display();

			$this->scoreboard = $scoreboard;
			$this->world = $world;

			return;
		}

		// Fall back to the default board when multi-world is enabled but
		// the current world has no board configured.
		if(ScoreHudSettings::isMultiWorld() && !ScoreHudSettings::useDefaultBoard()){
			if($this->scoreboard !== null || $this->world !== null){
				$this->removeObjective();
			}

			$this->scoreboard = null;
			$this->world = null;

			return;
		}

		$this->constructDefaultBoard($calledFromTask);
	}

	/**
	 * Used for handling the default scoreboard.
	 */
	private function constructDefaultBoard(bool $calledFromTask): void{
		$this->plugin->setScore($this->player, $calledFromTask);

		if($calledFromTask && $this->scoreboard !== null && $this->world === $this->player->getWorld()->getFolderName()){
			$this->scoreboard->display();

			return;
		}

		$scoreboard = ScoreboardHelper::createDefault($this);
		$scoreboard->update()->display();

		$this->scoreboard = $scoreboard;
		$this->world = $this->player->getWorld()->getFolderName();
	}

	public function close(): void{
		$this->removeObjective(true);

		HelperUtils::destroy($this->player);
		$this->scoreboard = null;
		$this->world = null;
	}

	private function removeObjective(bool $removeCache = false): void{
		if(!$this->player->isOnline() || !$this->player->isConnected()){
			return;
		}

		try{
			ScoreFactory::removeObjective($this->player, $removeCache);
		}catch(ScoreFactoryException){
			// The player may have disconnected between the check and the send.
		}
	}
}
