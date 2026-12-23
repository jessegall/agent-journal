<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;

#[Handles(DeleteAutomationCommand::class)]
final readonly class DeleteAutomationHandler extends CommandHandler
{
    /**
     * Deletes the automation.
     */
    public function handle(DeleteAutomationCommand $command, Automation $automation): void
    {
        foreach ($command->version as $version) {
            $automation->assertVersion($version);
        }

        $automation->delete();
    }
}
