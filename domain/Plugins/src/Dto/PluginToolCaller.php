<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The agent that called a tool of a plugin: who it is, where it works and who else is at work there.
 */
final class PluginToolCaller extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  string  $projectId
     * @param  list<string>  $actorIdsAtWork  the agents whose run in the project has not ended
     * @param  list<Mount>  $copyMounts  the agent's copy, read only; empty when the tool reads none
     * @param  Option<MountSource>  $data  the folder the plugin keeps in the project; none when the tool takes none
     * @param  Option<MountSource>  $memory  what the scans of the project remember, for a tool of a plugin that scans
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $projectId,
        public readonly array $actorIdsAtWork,
        public readonly array $copyMounts = [],
        public readonly Option $data = new None(),
        public readonly Option $memory = new None(),
    ) {}
}
