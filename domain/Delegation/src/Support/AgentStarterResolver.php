<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\MachineAgentStarter;

/**
 * Finds what starts agents on a machine by its name.
 */
final readonly class AgentStarterResolver
{
    public function __construct(private Journal $journal) {}

    /**
     * The provider of named machine starts, when that feature is on.
     *
     * @return Option<MachineAgentStarter>
     */
    public function machineStarter(): Option
    {
        $starters = $this->journal->extensions()->implementing(MachineAgentStarter::class)->make();

        return Option::fromArraysValue($starters, 0);
    }
}
