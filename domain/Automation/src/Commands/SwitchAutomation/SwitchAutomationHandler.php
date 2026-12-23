<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\SwitchAutomation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Models\Automation;

#[Handles(SwitchAutomationCommand::class)]
final readonly class SwitchAutomationHandler extends CommandHandler
{
    /**
     * The automation, on or off.
     */
    public function handle(Automation $automation, SwitchAutomationData $data): Automation
    {
        $automation->switchWith($data);

        return $automation;
    }
}
