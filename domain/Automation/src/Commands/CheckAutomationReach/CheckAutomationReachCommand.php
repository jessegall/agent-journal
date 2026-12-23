<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CheckAutomationReach;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Stops an automation whose places are no longer available.
 *
 * @extends AutomationCommand<null>
 */
#[InternalCommand]
final readonly class CheckAutomationReachCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
    ) {}
}
