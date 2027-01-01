<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\WriterWork;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationNamer;
use Domain\Automation\Support\AutomationTriggers;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Support\ServiceUseEditor;

#[Handles(CreateAutomationCommand::class)]
final readonly class CreateAutomationHandler extends CommandHandler
{
    public function __construct(
        private ActionRegistry $actions,
        private ReachAccess $reachAccess,
        private EditorAccess $editorAccess,
        private AutomationTriggers $triggers,
        private ServiceUseEditor $services,
        private AutomationNamer $names,
        private WriterWork $work,
    ) {}

    /**
     * The new automation of the actor.
     */
    public function handle(CreateAutomationCommand $command, Actor $actor): Automation
    {
        $data = $command->data;
        $place = RecordReference::fromText($data->place);

        $this->triggers->assertFits($data->trigger, $actor, $place);
        $this->reachAccess->assertMaySetCheck($actor, $data->trigger);

        $action = $this->actions->chosenBy($actor, $data->action, $place);

        $none = new ServiceUseBag();
        $services = $none->with($this->services->checked($actor, $place, $none, $data->integrations));

        $automation = Automation::create($actor, $action, $data->named($this->names), $this->editorAccess, $services);

        $automation->keepWork($this->work->subjects());

        return $automation;
    }
}
