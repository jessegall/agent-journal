<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\LinksReceipts;
use Domain\Automation\Data\AutomationHistoryData;
use Domain\Automation\Data\AutomationRunRowData;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\ActionRegistry;

/**
 * Reads the runs of an automation as its history shows them to the viewer.
 */
final readonly class AutomationHistoryReader
{
    /**
     * What the request to run it now is named after when it never ran.
     */
    private const string NO_RUN = 'none';

    public function __construct(
        private ActionRegistry $actions,
        private AutomationPolicy $policy,
        private CurrentActor $current,
    ) {}

    /**
     * Every run the automation keeps, the newest first, with what the viewer may do about them.
     */
    public function historyOf(Automation $automation): AutomationHistoryData
    {
        $canChange = $this->policy->update($this->current->actor(), $automation);
        $action = Option::fromArraysValue($this->actions->all(), $automation->action->key);
        $rows = [];

        foreach ($automation->runs()->latest('id')->get() as $run) {
            $isTriable = $canChange && $run->status->is(RunStatus::Failed);

            $rows[] = AutomationRunRowData::ofRun(
                $run,
                self::outcomeOf($run, $action),
                self::addressOf($automation, $run, $action),
                Option::when($isTriable, static fn (): PageActionData => self::tryAgain($run)),
            );
        }

        return new AutomationHistoryData(
            $rows,
            Option::when($canChange, static fn (): PageActionData => self::runNow($automation, $rows)),
        );
    }

    /**
     * How the run ended, in the words of its action once that is done.
     *
     * @param  AutomationRun  $run
     * @param  Option<Action>  $action
     * @return string
     */
    private static function outcomeOf(AutomationRun $run, Option $action): string
    {
        return match ($run->status) {
            RunStatus::Succeeded => $action
                ->map(static fn (Action $one): string => $one->describe()->doneLabel)
                ->getOrElse($run->status->label()),
            RunStatus::Skipped => trans_choice('automation.run.skipped', $run->times),
            default => $run->status->label(),
        };
    }

    /**
     * The address of what the run did; none when nothing can be opened.
     *
     * @param  Automation  $automation
     * @param  AutomationRun  $run
     * @param  Option<Action>  $action
     * @return Option<string>
     */
    private static function addressOf(Automation $automation, AutomationRun $run, Option $action): Option
    {
        $place = $automation->placeReference();
        $links = $action->filter(static fn (Action $one): bool => $one instanceof LinksReceipts);

        return $run->receipt
            ->map(RecordReference::fromText(...))
            ->flatMap(static fn (RecordReference $receipt): Option => $links->flatMap(
                static fn (LinksReceipts $one): Option => $one->receiptAddress($receipt, $place),
            ));
    }

    /**
     * The action that tries the failed run again.
     */
    private static function tryAgain(AutomationRun $run): PageActionData
    {
        return PageActionData::ofCommand(
            __('automation.run.try_again'),
            TryAutomationRunAgainCommand::class,
            $run->automation_id,
            ['run' => $run->id],
        );
    }

    /**
     * The action that runs the automation now, named after its newest run: pressed twice it asks for one run. It is
     * confirmed when it uses up the one run the automation has.
     *
     * @param  Automation  $automation
     * @param  list<AutomationRunRowData>  $rows
     * @return PageActionData
     */
    private static function runNow(Automation $automation, array $rows): PageActionData
    {
        $newest = array_first($rows)->id ?? self::NO_RUN;

        $action = PageActionData::ofCommand(
            __('automation.run.now'),
            RunAutomationNowCommand::class,
            $automation->id,
            ['requestKey' => "after:{$newest}"],
        );

        if ($automation->limit->isNot(Limit::Once)) {
            return $action;
        }

        return $action->withConfirm(__('automation.run.now_uses_once'));
    }
}
