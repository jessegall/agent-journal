<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomation;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationRunResource;

/**
 * Has an automation run for an occurrence that was picked from it, once. Gives back the run, or none when the automation
 * changed since the pick, already ran for it or still has a run to do.
 *
 * @extends AutomationCommand<Option<AutomationRunResource>>
 */
#[InternalCommand]
final readonly class RunAutomationCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public OccurrenceData $occurrence,
    ) {}
}
