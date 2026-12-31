<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateExampleAutomations;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\MadeAutomationsData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationTriggers;
use Domain\Automation\Support\DraftAssembler;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\ExampleDefinitionReader;
use Domain\Automation\Support\ExampleRegistry;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\ServiceRegistry;

#[Handles(CreateExampleAutomationsCommand::class)]
final readonly class CreateExampleAutomationsHandler extends CommandHandler
{
    public function __construct(
        private ExampleRegistry $examples,
        private ExampleDefinitionReader $definitions,
        private DraftAssembler $assembler,
        private AutomationTriggers $triggers,
        private ReachAccess $reach,
        private ActionRegistry $actions,
        private ServiceRegistry $services,
        private EditorAccess $editors,
    ) {}

    /**
     * The new automations, in the order the examples stand in.
     */
    public function handle(CreateExampleAutomationsCommand $command, Actor $actor): MadeAutomationsData
    {
        $data = $command->data;
        $place = RecordReference::fromText($data->place);
        $made = [];

        foreach (array_unique($data->examples) as $key) {
            $example = $this->examples->find($key)->getOrThrow(AutomationRefused::exampleGone());

            $made[] = $this->pausedFrom($example, $actor, $place, $data->timezone);
        }

        return new MadeAutomationsData(array_column($made, 'id'), $made[0]->version);
    }

    /**
     * The automation of one example, switched off before anything can start it.
     */
    private function pausedFrom(
        AutomationExample $example,
        Actor $actor,
        RecordReference $place,
        string $timezone,
    ): Automation {
        $definition = $this->definitions->read($example, $actor, $place, $timezone);
        $data = $this->assembler->dataOf($definition, $place);

        $this->triggers->assertFits($data->trigger, $actor, $place);
        $this->reach->assertMaySetCheck($actor, $data->trigger);

        $action = $this->actions->chosenBy($actor, $data->action, $place);
        $services = $this->services->settledIn($definition->services(), $place);

        $automation = Automation::create($actor, $action, $data, $this->editors, $services);

        $automation->switchWith($actor, SwitchAutomationData::new(false, $automation->version), $this->editors);

        return $automation;
    }
}
