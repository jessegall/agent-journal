<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationNow;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Contracts\ChangesAutomation;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Runs an automation at once, whether it is on or off, and gives back the run. The same request gives the same run.
 *
 * @extends AutomationCommand<AutomationRunResource>
 */
#[PageCommand]
#[Policy(Automation::class, Authorize::Update)]
final readonly class RunAutomationNowCommand extends AutomationCommand
    implements ChangesAutomation, StartsOutsideDispatch
{
    /**
     * @param  string  $automationId
     * @param  RunNowData  $data
     * @param  Option<int>  $version
     */
    public function __construct(
        #[Target(Automation::class)]
        public string $automationId,
        public RunNowData $data,
        public Option $version = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return true;
    }
}
