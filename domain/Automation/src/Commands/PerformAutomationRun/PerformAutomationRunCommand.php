<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;

/**
 * Does the work of a run as the actor who made its automation and keeps its receipt, both or neither. A run that ended
 * is given back as it is.
 *
 * @extends AutomationCommand<AutomationRunResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class PerformAutomationRunCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        #[Target(AutomationRun::class)]
        public string $runId,
    ) {}
}
