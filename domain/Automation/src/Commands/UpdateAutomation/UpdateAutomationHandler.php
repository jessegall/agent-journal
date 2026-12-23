<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UpdateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;

#[Handles(UpdateAutomationCommand::class)]
final readonly class UpdateAutomationHandler extends CommandHandler
{
    public function __construct(private ActionRegistry $actions, private AutomationAccess $access) {}

    /**
     * The automation as the actor changed it.
     */
    public function handle(UpdateAutomationCommand $command, Automation $automation, Actor $actor): Automation
    {
        $action = $this->actions->chosenBy($actor, $command->data->action);

        $automation->updateWith($actor, $action, $command->data, $this->access);

        return $automation;
    }
}
