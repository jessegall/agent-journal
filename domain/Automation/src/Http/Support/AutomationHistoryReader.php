<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\LinksReceipts;
use Domain\Automation\Data\AutomationHistoryData;
use Domain\Automation\Data\AutomationRunItemData;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\CheckRunnerRegistry;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Support\Reach;

/**
 * Reads the runs of an automation as its history shows them to the viewer.
 */
final readonly class AutomationHistoryReader
{
    public function __construct(
        private ActionRegistry $actions,
        private AutomationPolicy $policy,
        private CurrentActor $current,
        private PlaceAccessRegistry $places,
        private CheckRunnerRegistry $checks,
    ) {}

    /**
     * Every run the automation keeps, the newest first, with what the viewer may do about them.
     */
    public function historyOf(Automation $automation): AutomationHistoryData
    {
        $viewer = $this->current->actor();
        $reach = $automation->reach($this->actions);
        $canChange = $this->mayChange($viewer, $automation, $reach);
        $trigger = $automation->trigger;
        $actions = $this->actions->all();
        $items = [];
        $readable = [];
        $allowedTargets = [];

        $batches = $automation->runs()->lazyByIdDesc(QueryLimit::RECORD_LIMIT)->chunk(QueryLimit::RECORD_LIMIT);

        foreach ($batches as $batch) {
            $readable = $this->withPlacesOf($batch->values()->all(), $viewer, $readable);

            foreach ($batch as $run) {
                if (! self::isReadable($run, $readable)) {
                    continue;
                }

                $actionKey = $run->action_key->getOrElse($automation->action->key);
                $action = Option::fromArraysValue($actions, $actionKey);
                $isTriable = $canChange && $automation->canTryAgain($run);

                $outcome = self::outcomeOf($run, $action);
                $address = self::addressOf($automation, $run, $action);
                $tryAgain = Option::when($isTriable, static fn (): PageActionData => self::tryAgain($run));
                $output = new None();

                if ($run->cause->is(RunCause::Check)) {
                    foreach ($run->event_subject as $subject) {
                        $allowedTargets[$subject] ??= $this->checks->allowsTarget(
                            $viewer,
                            RecordReference::fromText($subject),
                        );

                        $output = $allowedTargets[$subject] ? $run->check_output : new None();
                    }
                }

                $items[] = AutomationRunItemData::ofRun($run, $outcome, $address, $tryAgain, $output);
            }
        }

        $runNow = Option::when(
            $canChange && ! $trigger->isCheck(),
            static fn (): PageActionData => self::runNow($automation),
        );

        return AutomationHistoryData::from([
            'runs' => $items,
            'runNow' => $runNow,
        ]);
    }

    /**
     * Which places the viewer may read, with those of these runs that were not asked about before.
     *
     * @param  array<int, AutomationRun>  $runs
     * @param  Actor  $viewer
     * @param  array<string, bool>  $known  whether the viewer may read, by the place as text
     * @return array<string, bool>
     */
    private function withPlacesOf(array $runs, Actor $viewer, array $known): array
    {
        $unknown = [];

        foreach ($runs as $run) {
            foreach ($run->involvedPlaces() as $place) {
                if (! isset($known[$place->toText()])) {
                    $unknown[$place->toText()] = $place;
                }
            }
        }

        $allowed = $this->places->readableAmong($viewer, array_values($unknown));

        foreach (array_keys($unknown) as $place) {
            $known[$place] = in_array($place, $allowed, true);
        }

        return $known;
    }

    /**
     * Whether the viewer may read every place the run reaches.
     *
     * @param  AutomationRun  $run
     * @param  array<string, bool>  $readable
     * @return bool
     */
    private static function isReadable(AutomationRun $run, array $readable): bool
    {
        return array_all(
            $run->involvedPlaces(),
            static fn (RecordReference $place): bool => $readable[$place->toText()],
        );
    }

    /**
     * Whether the viewer may start the automation, also where its work reaches outside its own chat.
     */
    private function mayChange(Actor $viewer, Automation $automation, Reach $reach): bool
    {
        if (! $automation->decision->permitsWork() || ! $this->policy->update($viewer, $automation)) {
            return false;
        }

        return ! $reach->leavesHome() || $reach->isAllowedFor($viewer, $this->places);
    }

    /**
     * How the run ended, in the words of its action once that is done.
     *
     * @param  AutomationRun  $run
     * @param  Option<Action>  $action
     * @return string
     */
    private static function outcomeOf(AutomationRun $run, Option $action = new None()): string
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
    private static function addressOf(Automation $automation, AutomationRun $run, Option $action = new None()): Option
    {
        $home = $automation->homeReference();

        foreach ($action as $provider) {
            if ($provider instanceof LinksReceipts) {
                return $run->receipt
                    ->map(RecordReference::fromText(...))
                    ->flatMap($provider->receiptAddress(?, $home));
            }
        }

        return None::create();
    }

    /**
     * The action that tries the failed run again.
     */
    private static function tryAgain(AutomationRun $run): PageActionData
    {
        return PageActionData::ofCommand(
            __('core.frontend.words.try_again'),
            TryAutomationRunAgainCommand::class,
            $run->automation_id,
            ['run' => $run->id],
        );
    }

    /**
     * The action that runs the automation now, named after its newest run: pressed twice it asks for one run. It is
     * confirmed when it uses up the one run the automation has.
     */
    private static function runNow(Automation $automation): PageActionData
    {
        $action = PageActionData::ofCommand(
            __('automation.run.now'),
            RunAutomationNowCommand::class,
            $automation->id,
            ['requestKey' => $automation->runNowKey()],
        );

        if ($automation->limit->isNot(Limit::Once)) {
            return $action;
        }

        if ($automation->hasUsedOnce()) {
            return $action->withDisabledReason(__('automation.refused.used_once'));
        }

        return $action->withConfirm(__('automation.run.now_uses_once'));
    }
}
