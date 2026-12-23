<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;

#[Handles(CreateAutomationCommand::class)]
final readonly class CreateAutomationHandler extends CommandHandler
{
    public function __construct(private ActionRegistry $actions) {}

    /**
     * The new automation of the actor.
     */
    public function handle(Actor $actor, CreateAutomationData $data): Automation
    {
        $action = $this->actions->chosenBy($actor, $data->action);

        return Automation::create($actor, $action, $data);
    }
}
