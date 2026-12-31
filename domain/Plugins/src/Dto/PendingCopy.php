<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A call of a tool that waits for the files of the agent's copy from the machine they are on.
 */
final class PendingCopy extends JournalDto
{
    /**
     * @param  string  $pluginId
     * @param  string  $projectPluginId
     * @param  string  $toolName
     * @param  array<string, mixed>  $input
     * @param  string  $actorId
     * @param  Option<string>  $baseFolder  the copy of the newest scan, which the files that differ are laid over
     */
    public function __construct(
        public readonly string $pluginId,
        public readonly string $projectPluginId,
        public readonly string $toolName,
        #[RawData('the input of a tool call as the agent gave it')]
        public readonly array $input,
        public readonly string $actorId,
        public readonly Option $baseFolder = new None(),
    ) {}

    /**
     * The same call, laid over the copy in the folder.
     */
    public function over(string $baseFolder): self
    {
        return clone ($this, ['baseFolder' => new Some($baseFolder)]);
    }
}
