<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;

#[Handles(CreateAutomationCommand::class)]
final readonly class CreateAutomationHandler extends CommandHandler
{
    public function __construct(private ActionRegistry $actions, private AutomationAccess $access) {}

    /**
     * The new automation of the actor.
     */
    public function handle(CreateAutomationCommand $command, Actor $actor): Automation
    {
        $action = $this->actions->chosenBy($actor, $command->data->action);

        return Automation::create($actor, $action, $command->data, $this->access);
    }
}
