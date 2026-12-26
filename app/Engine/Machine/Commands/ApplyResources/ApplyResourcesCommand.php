<?php

declare(strict_types=1);

namespace App\Engine\Machine\Commands\ApplyResources;

use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Divides the machine as a user chose it; what is none follows from the machine again.
 *
 * @extends Command<null>
 */
final readonly class ApplyResourcesCommand extends Command
{
    /**
     * @param  Option<int>  $dockerMegabytes  what Docker may use of the machine
     * @param  Option<int>  $agentMegabytes  what agents and their commands may use together
     * @param  Option<int>  $agentsAtOnce
     * @param  Option<int>  $commandsAtOnce  how many long ones
     * @param  Option<int>  $shortCommandsAtOnce
     * @param  Option<bool>  $waitsForMemory  whether a process waits for the memory it needs
     */
    public function __construct(
        public Option $dockerMegabytes,
        public Option $agentMegabytes,
        public Option $agentsAtOnce,
        public Option $commandsAtOnce,
        public Option $shortCommandsAtOnce = new None(),
        public Option $waitsForMemory = new None(),
    ) {}
}
