<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UpdateAutomation;

use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;

/**
 * Changes what an automation is called, when it runs and what it does.
 *
 * @extends AutomationCommand<AutomationResource>
 */
final readonly class UpdateAutomationCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public UpdateAutomationData $data,
    ) {}
}
