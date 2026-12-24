<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DecideAutomationReach;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;

/**
 * Records the responsible user's answer to an automation's reach.
 *
 * @extends AutomationCommand<AutomationResource>
 */
#[PageCommand]
final readonly class DecideAutomationReachCommand extends AutomationCommand implements AuthenticatedCommand, ChangesAutomation
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public int $version,
        public bool $approved,
    ) {}
}
