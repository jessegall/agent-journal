<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomation;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Models\Automation;

/**
 * Deletes an automation and its runs; what they did stays.
 *
 * @extends AutomationCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Automation::class, Authorize::Delete)]
final readonly class DeleteAutomationCommand extends AutomationCommand implements ChangesAutomation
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
