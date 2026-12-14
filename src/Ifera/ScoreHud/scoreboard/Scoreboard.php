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

namespace Ifera\ScoreHud\scoreboard;

use Ifera\ScoreHud\ScoreHudSettings;
use Ifera\ScoreHud\session\PlayerSession;
use Ifera\ScoreHud\utils\HelperUtils;
use jackmd\scorefactory\ScoreFactory;
use function array_keys;
use function array_values;
use function str_contains;
use function str_repeat;
use function str_replace;
use function strlen;
use function trim;

class Scoreboard{

	/** @var string[] */
	private array $formattedLines = [];

	public function __construct(
		private PlayerSession $session,
		private array $lines = [],
		private array $tags = []
	) {}

	public function getSession(): PlayerSession{
		return $this->session;
	}

	/**
	 * @return string[]
	 */
	public function getLines(): array{
		return $this->lines;
	}

	/**
	 * Returns the first line containing the given tag or -1 when the tag
	 * is not used by this board.
	 */
	public function getLineOfTag(ScoreTag $tag): int{
		foreach($this->lines as $index => $line){
			if(str_contains($line, $tag->getId())){
				return $index;
			}
		}

		return -1;
	}

	/**
	 * Returns every line containing the given tag.
	 *
	 * @return int[]
	 */
	public function getLinesOfTag(ScoreTag $tag): array{
		$lines = [];

		foreach($this->lines as $index => $line){
			if(str_contains($line, $tag->getId())){
				$lines[] = $index;
			}
		}

		return $lines;
	}

	public function getLine(int $index): string{
		return $this->lines[$index] ?? "";
	}

	/**
	 * @return ScoreTag[]
	 */
	public function getTags(): array{
		return $this->tags;
	}

	/**
	 * @param ScoreTag[] $tags
	 */
	public function setTags(array $tags): void{
		$this->tags = $tags;
	}

	public function getTag(string $name, &$index = null): ?ScoreTag{
		foreach($this->tags as $key => $scoreTag){
			if($scoreTag->getName() === $name || $scoreTag->getId() === $name){
				$index = $key;

				return $scoreTag;
			}
		}

		return null;
	}

	public function setTag(int $index, ScoreTag $tag): void{
		$this->tags[$index] = $tag;
	}

	/**
	 * Returns tags used by the scoreboard indexed by their
	 * id followed by its value.
	 *
	 * @return array<string, string>
	 */
	public function getProcessedTags(): array{
		$processedTags = [];

		foreach($this->tags as $tag){
			$processedTags[$tag->getId()] = $tag->getValue();
		}

		return $processedTags;
	}

	public function handleSingleTagUpdate(ScoreTag $tag): self{
		return $this->handleTagUpdates([$tag]);
	}

	/**
	 * Updates all lines containing one of the given tags. Lines are only
	 * recalculated and sent once, even when several tags share a line.
	 *
	 * @param ScoreTag[] $tags
	 */
	public function handleTagUpdates(array $tags): self{
		$player = $this->session->getPlayer();

		if(!$player->isOnline() || !$player->isConnected() || HelperUtils::isDisabled($player) || ScoreHudSettings::isInDisabledWorld($player->getWorld()->getFolderName())){
			return $this;
		}

		$processedTags = $this->getProcessedTags();
		$linesToSend = [];

		foreach($tags as $tag){
			if(!$tag instanceof ScoreTag){
				continue;
			}

			foreach($this->getLinesOfTag($tag) as $index){
				if(isset($linesToSend[$index])){
					continue;
				}

				$line = $this->formatLine($this->getLine($index), $processedTags);
				$this->formattedLines[$index] = $line;
				$linesToSend[$index] = $line;
			}
		}

		foreach($linesToSend as $index => $line){
			ScoreFactory::sendLine($player, $index + 1, ScoreFactory::setScoreLine($player, $index + 1, $line));
		}

		return $this;
	}

	public function update(): self{
		$player = $this->session->getPlayer();

		if(!$player->isOnline() || !$player->isConnected() || HelperUtils::isDisabled($player) || ScoreHudSettings::isInDisabledWorld($player->getWorld()->getFolderName())){
			return $this;
		}

		$tags = $this->getProcessedTags();
		$formatted = [];
		$duplicateCounts = [];
		$usedLines = [];
		$maxLength = 0;

		foreach($this->lines as $line){
			$maxLength = max($maxLength, strlen($line));
		}

		$i = 0;

		foreach($this->lines as $index => $line){
			$i++;

			if($i > 15){
				break;
			}

			if(trim($line) === ""){
				$line = " ";
			}

			$duplicateCounts[$line] = ($duplicateCounts[$line] ?? 0) + 1;

			if($duplicateCounts[$line] > 1){
				$line .= str_repeat(" ", $duplicateCounts[$line] - 1);
			}

			$line = " " . $line . ($maxLength === 0 || strlen($line) >= $maxLength ? " " : "") . " ";
			$formattedLine = str_replace(array_keys($tags), array_values($tags), $line);

			// Minecraft does not render two scoreboard lines with the same
			// text, so make repeated lines unique with trailing spaces.
			while(isset($usedLines[$formattedLine])){
				$formattedLine .= " ";
			}

			$usedLines[$formattedLine] = true;
			$formatted[$index] = $formattedLine;
		}

		$this->formattedLines = $formatted;

		return $this;
	}

	public function display(): self{
		$player = $this->session->getPlayer();

		if(!$player->isOnline() || !$player->isConnected() || HelperUtils::isDisabled($player) || ScoreHudSettings::isInDisabledWorld($player->getWorld()->getFolderName())){
			return $this;
		}

		$i = 0;

		foreach($this->formattedLines as $formattedLine){
			$i++;

			if($i > 15){
				break;
			}

			ScoreFactory::setScoreLine($player, $i, $formattedLine);
		}

		ScoreFactory::sendLines($player);

		return $this;
	}

	/**
	 * @param array<string, string> $tags
	 */
	private function formatLine(string $line, array $tags): string{
		if(trim($line) === ""){
			$line = " ";
		}

		return " " . str_replace(array_keys($tags), array_values($tags), $line) . " ";
	}
}
