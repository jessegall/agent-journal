<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PruneAutomationHistory;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Removes the settled history beyond the configured count for one automation.
 *
 * @extends AutomationCommand<void>
 */
#[InternalCommand]
final readonly class PruneAutomationHistoryCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
    ) {}
}
