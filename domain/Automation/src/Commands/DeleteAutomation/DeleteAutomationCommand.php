<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomation;

use App\Engine\Bus\Attributes\Target;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Deletes an automation and its runs; what they did stays.
 *
 * @extends AutomationCommand<null>
 */
final readonly class DeleteAutomationCommand extends AutomationCommand
{
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
    ) {}
}
