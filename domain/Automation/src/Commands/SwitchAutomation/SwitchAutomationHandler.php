<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\SwitchAutomation;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\AutomationAccess;

#[Handles(SwitchAutomationCommand::class)]
final readonly class SwitchAutomationHandler extends CommandHandler
{
    public function __construct(private AutomationAccess $access, private CurrentActor $current) {}

    /**
     * The automation, on or off.
     */
    public function handle(SwitchAutomationCommand $command, Automation $automation): Automation
    {
        $automation->assertVersion($command->data->version);

        if ($command->data->isOn) {
            $this->access->assertMayRun($this->current->actor(), $automation);

            if ($automation->reach()->leavesHome() && ! $this->access->originalActorsHaveAccess($automation)) {
                throw AutomationRefused::unavailableReach();
            }
        }

        $automation->switchWith($command->data);

        return $automation;
    }
}
