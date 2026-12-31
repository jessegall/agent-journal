<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UpdateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\WriterWork;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationNamer;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\ServiceUseEditor;
use Domain\Automation\Support\AutomationTriggers;

#[Handles(UpdateAutomationCommand::class)]
final readonly class UpdateAutomationHandler extends CommandHandler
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
     * The automation as the actor changed it.
     */
    public function handle(UpdateAutomationCommand $command, Automation $automation, Actor $actor): Automation
    {
        $data = $command->data;
        $place = $automation->homeReference();

        $this->triggers->assertFits($data->trigger, $actor, $place);
        $this->reachAccess->assertMaySetCheck($actor, $data->trigger);

        $action = $this->actions->chosenBy($actor, $data->action, $place);

        $before = $automation->services();
        $services = $before->with($this->services->checked($actor, $place, $before, $data->integrations));

        $automation->updateWith($actor, $action, $data->named($this->names), $this->editorAccess, $services);

        $automation->keepWork($this->work->subjects());

        return $automation;
    }
}
