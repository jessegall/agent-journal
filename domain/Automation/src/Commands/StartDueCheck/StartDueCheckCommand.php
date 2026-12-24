<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\StartDueCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Requests a check when its next scheduled time has arrived. @extends AutomationCommand<void>
 */
#[InternalCommand]
final readonly class StartDueCheckCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
    ) {}
}
