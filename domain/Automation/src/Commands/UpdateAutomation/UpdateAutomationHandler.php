<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UpdateAutomation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Models\Automation;

#[Handles(UpdateAutomationCommand::class)]
final readonly class UpdateAutomationHandler extends CommandHandler
{
    /**
     * The automation as it was changed.
     */
    public function handle(Automation $automation, UpdateAutomationData $data): Automation
    {
        $automation->updateWith($data);

        return $automation;
    }
}
