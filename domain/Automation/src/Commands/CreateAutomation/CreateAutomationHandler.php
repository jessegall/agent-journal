<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Models\Automation;

#[Handles(CreateAutomationCommand::class)]
final readonly class CreateAutomationHandler extends CommandHandler
{
    /**
     * The new automation of the actor.
     */
    public function handle(Actor $actor, CreateAutomationData $data): Automation
    {
        return Automation::create($actor, $data);
    }
}
