<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\TryAutomationRunAgain;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationRunResource;

/**
 * Has a failed run of an automation do its work after all. A run that did not fail is given back as it is.
 *
 * @extends AutomationCommand<AutomationRunResource>
 */
#[PageCommand]
#[Policy(Automation::class, Authorize::Update)]
final readonly class TryAutomationRunAgainCommand extends AutomationCommand implements ChangesAutomation
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public string $runId,
    ) {}
}
