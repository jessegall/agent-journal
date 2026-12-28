<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FailAutomationRun;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;

/**
 * Ends a run whose work could not be done, with the reason in a few words. A run that ended stays as it is.
 *
 * @extends AutomationCommand<Option<AutomationRunResource>>
 */
#[InternalCommand]
final readonly class FailAutomationRunCommand extends AutomationCommand
{
    /**
     * @var Option<string>
     */
    #[Target(AutomationRun::class)]
    public Option $runId;

    /**
     * @param  string  $runId
     * @param  string  $reason
     * @param  Option<int>  $version
     */
    public function __construct(
        string $runId,
        public string $reason,
        public Option $version = new None(),
    ) {
        $this->runId = new Some($runId);
    }
}
