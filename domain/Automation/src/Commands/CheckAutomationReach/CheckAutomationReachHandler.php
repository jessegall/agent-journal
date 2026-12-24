<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CheckAutomationReach;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\AutomationAccess;

/**
 * Stops active cross-inbox work when any of its actors loses access.
 */
#[Handles(CheckAutomationReachCommand::class)]
final readonly class CheckAutomationReachHandler extends CommandHandler
{
    public function __construct(private AutomationAccess $access) {}

    /**
     * Rechecks the current reach under the automation lock.
     */
    public function handle(CheckAutomationReachCommand $command, Automation $automation): void
    {
        $canRun = $automation->decision->permitsWork()
            && $automation->status->isOneOf(AutomationStatus::On, AutomationStatus::Off);

        if ($canRun && ! $this->access->originalActorsHaveAccess($automation)) {
            $automation->lostReach();
        }
    }
}
