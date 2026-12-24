<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomation;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\Automation;

/**
 * Deletes an automation and its runs; what they did stays.
 *
 * @extends AutomationCommand<null>
 */
#[PageCommand]
final readonly class DeleteAutomationCommand extends AutomationCommand
{
    /**
     * @param  string  $automationId
     * @param  Option<int>  $version
     */
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public Option $version = new None(),
    ) {}
}
