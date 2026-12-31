<?php

declare(strict_types=1);

namespace Domain\Tasks\Automation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\OpensOnPass;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\ApprovedTaskChecks;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Override;

/**
 * Opens the blocked task whose approved check passed.
 */
#[ActionKey(ApprovedTaskChecks::ACTION)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class OpenTaskOnCheck implements OpensOnPass
{
    public function __construct(private CommandBus $commands, private ApprovedTaskChecks $checks) {}

    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => __('tasks.automation.open_on_check'),
            'doneLabel' => __('tasks.automation.opened_on_check'),
            'needsText' => false,
            'icon' => Icon::Todos,
        ]);
    }

    #[Override]
    public function chatField(): Option
    {
        return new None();
    }

    #[Override]
    public function assertTakes(array $input): void {}

    #[Override]
    public function isStillWanted(string $automationId, string $makerId, CheckTriggerData $check): bool
    {
        return $this->checks->isStillWanted($automationId, $makerId, $check);
    }

    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        $line = __('tasks.waits.check_passed');
        $meet = new MeetTaskWaitsCommand(TaskWaitTypes::APPROVED_CHECK, [$execution->automationId], $line);

        $this->commands->dispatch($meet);

        return OutcomeData::completed(RecordReference::to(Task::class, $execution->action->inputOf('task')->get()));
    }
}
