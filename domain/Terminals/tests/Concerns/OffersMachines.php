<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Machines\Resources\MachineResource;
use Domain\Machines\Tests\Concerns\ConnectsMachines;

/**
 * Creates machine connections through the commands that the browser and worker use.
 */
trait OffersMachines
{
    use ConnectsMachines;

    /**
     * The start of an agent for the parent on the given machine, in a copy of its project.
     *
     * @param  MachineResource  $machine
     * @param  DriverRunContract  $parent
     * @param  Option<string>  $commit
     * @param  Option<string>  $project
     * @return StartAgentCommand
     */
    protected function startOnMachine(
        MachineResource $machine,
        DriverRunContract $parent,
        Option $commit = new None(),
        Option $project = new None(),
    ): StartAgentCommand {
        return self::startAt(new OnMachine($machine->name->get(), new Some($parent->origin()), $project, $commit));
    }

    /**
     * The start of an agent at the place.
     */
    protected static function startAt(OnMachine $place): StartAgentCommand
    {
        $provider = new CodexAccountProvider()->key();
        $data = NewAgentData::new($provider, 'gpt-6-luna', 'low', 'Reader', role: new Some('Reader'));

        return new StartAgentCommand($place, $data);
    }
}
