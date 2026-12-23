<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UpdateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;

#[Handles(UpdateAutomationCommand::class)]
final readonly class UpdateAutomationHandler extends CommandHandler
{
    public function __construct(private ActionRegistry $actions) {}

    /**
     * The automation as the actor changed it.
     */
    public function handle(Automation $automation, Actor $actor, UpdateAutomationData $data): Automation
    {
        $action = $this->actions->chosenBy($actor, $data->action);

        $automation->updateWith($action, $data);

        return $automation;
    }
}
