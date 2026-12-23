<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FailAutomationRun;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;

/**
 * Ends a run whose work could not be done, with the reason in a few words. A run that ended stays as it is.
 *
 * @extends AutomationCommand<AutomationRunResource>
 */
#[InternalCommand]
final readonly class FailAutomationRunCommand extends AutomationCommand
{
    /**
     * @param  string  $automationId
     * @param  string  $runId
     * @param  string  $reason
     * @param  Option<int>  $version
     */
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        #[Target(AutomationRun::class)]
        public string $runId,
        public string $reason,
        public Option $version = new None(),
    ) {}
}
