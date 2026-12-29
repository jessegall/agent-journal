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
     * @param  bool  $waitsForMemory  whether a process waits for the memory it needs
     * @param  bool  $waitsForProcessor  whether a long process waits while the processor is full
     * @param  Option<int>  $dockerMegabytes  what Docker may use of the machine
     * @param  Option<int>  $agentMegabytes  what agents and their commands may use together
     * @param  Option<int>  $agentsAtOnce
     * @param  Option<int>  $commandsAtOnce  how many long ones
     * @param  Option<int>  $shortCommandsAtOnce
     */
    public function __construct(
        public bool $waitsForMemory = true,
        public bool $waitsForProcessor = true,
        public Option $dockerMegabytes = new None(),
        public Option $agentMegabytes = new None(),
        public Option $agentsAtOnce = new None(),
        public Option $commandsAtOnce = new None(),
        public Option $shortCommandsAtOnce = new None(),
    ) {}
}
