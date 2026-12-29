<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\SwitchAutomation;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\WorkAccess;

#[Handles(SwitchAutomationCommand::class)]
final readonly class SwitchAutomationHandler extends CommandHandler
{
    public function __construct(
        private ReachAccess $reachAccess,
        private WorkAccess $workAccess,
        private CurrentActor $current,
        private EditorAccess $editors,
    ) {}

    /**
     * The automation, on or off.
     */
    public function handle(SwitchAutomationCommand $command, Automation $automation): Automation
    {
        $automation->assertVersion($command->data->version);

        if ($command->data->isOn) {
            $this->reachAccess->assertMayRun($this->current->actor(), $automation);

            if (! $this->workAccess->allows($automation)) {
                throw AutomationRefused::unavailableReach();
            }
        }

        $automation->switchWith($this->current->actor(), $command->data, $this->editors);

        return $automation;
    }
}
