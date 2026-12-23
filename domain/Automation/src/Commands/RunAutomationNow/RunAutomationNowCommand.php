<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationNow;

use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationRunResource;

/**
 * Runs an automation at once, whether it is on or off, and gives back the run. The same request gives the same run.
 *
 * @extends AutomationCommand<AutomationRunResource>
 */
final readonly class RunAutomationNowCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public RunNowData $data,
    ) {}
}
