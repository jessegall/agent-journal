<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\AutomationNamer;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Support\ServiceUseEditor;
use Domain\Automation\Support\TriggerRegistry;

#[Handles(CreateAutomationCommand::class)]
final readonly class CreateAutomationHandler extends CommandHandler
{
    public function __construct(
        private ActionRegistry $actions,
        private AutomationAccess $access,
        private TriggerRegistry $triggers,
        private ServiceUseEditor $services,
        private AutomationNamer $names,
    ) {}

    /**
     * The new automation of the actor.
     */
    public function handle(CreateAutomationCommand $command, Actor $actor): Automation
    {
        $data = $command->data;
        $place = RecordReference::fromText($data->place);

        $this->triggers->assertFits($data->trigger, $actor, $place);
        $this->access->assertMaySetCheck($actor, $data->trigger);

        $action = $this->actions->chosenBy($actor, $data->action, $place);

        $none = new ServiceUseBag();
        $services = $none->with($this->services->checked($actor, $place, $none, $data->integrations));

        return Automation::create($actor, $action, $data->named($this->names), $this->access, $services);
    }
}
