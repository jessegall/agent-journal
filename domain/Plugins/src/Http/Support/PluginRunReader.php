<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Data\PluginCoverageData;
use Domain\Plugins\Data\PluginFactData;
use Domain\Plugins\Data\PluginOutcomeData;
use Domain\Plugins\Data\PluginRunActionsData;
use Domain\Plugins\Data\PluginRunPageData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\FindingReader;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Reads the page of one check run, with what the viewer may do with it.
 */
final readonly class PluginRunReader
{
    /**
     * How many characters of a commit name it among others.
     */
    private const int SHORT_COMMIT = 7;

    public function __construct(
        private RunReportReader $reports,
        private FindingReader $findings,
        private CurrentActor $current,
        private JournalOwners $owners,
        private ActorNameReader $names,
        private ProjectsApi $projects,
    ) {}

    /**
     * The page of the run.
     */
    public function read(PluginCheckRun $run): PluginRunPageData
    {
        $coverage = $this->reports->coverageOf($run);

        return PluginRunPageData::from([
            'outcome' => $this->outcomeOf($run, $coverage),
            'times' => [
                'queuedAt' => $run->created_at,
                'startedAt' => $run->startedAt()->map(self::momentOf(...)),
                'endedAt' => Option::fromValue($run->ended_at)->map(self::momentOf(...)),
            ],
            'coverage' => $coverage,
            'facts' => $this->factsOf($run),
            'details' => [
                ...PluginFactData::listOf(__('plugins.facts.snapshot'), Option::fromValue($run->snapshot_digest)),
                ...PluginFactData::listOf(__('plugins.facts.commit'), Option::fromValue($run->head)),
                ...PluginFactData::listOf(__('plugins.facts.checkout'), $run->checkout_id),
                ...PluginFactData::listOf(__('plugins.facts.check'), [$run->id]),
            ],
            'actions' => $this->actionsOf($run),
        ]);
    }

    /**
     * How the run stands, with the few words under it.
     *
     * @param  PluginCheckRun  $run
     * @param  Option<PluginCoverageData>  $coverage
     * @return PluginOutcomeData
     */
    private function outcomeOf(PluginCheckRun $run, Option $coverage = new None()): PluginOutcomeData
    {
        $reason = $this->reports->reasonOf($run);
        $missed = $coverage->map(self::missedOf(...))->getOrElse([]);

        $lines = match ($run->state) {
            CheckRunState::Queued => [$reason->getOrElse(__('plugins.outcomes.starts_soon'))],
            CheckRunState::Passed => [__('plugins.outcomes.no_findings')],
            CheckRunState::Findings => [$this->filesOf($run), ...$missed],
            CheckRunState::Incomplete => [...$reason, ...$missed],
            CheckRunState::Failed => [...$reason],
            CheckRunState::Running => self::progressOf($run),
            CheckRunState::Cancelled => [],
        };

        return PluginOutcomeData::from([
            'state' => $run->state,
            'isUnavailable' => $run->isUnavailable(),
            'label' => StateLabelData::fromPluginCheckRun($run)->label,
            'lines' => $lines,
            'reason' => $reason,
        ]);
    }

    /**
     * How many files have a finding, in words.
     */
    private function filesOf(PluginCheckRun $run): string
    {
        return trans_choice('plugins.outcomes.in_files', $this->findings->filesIn($run));
    }

    /**
     * How many of its files the running check looked at, in words; empty while its files are still copied.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    private static function progressOf(PluginCheckRun $run): array
    {
        if ($run->files_total === 0) {
            return [];
        }

        $checked = Number::format($run->files_checked);
        $total = Number::format($run->files_total);

        return [trans_choice('plugins.outcomes.files_checked', $run->files_total, [
            'checked' => $checked,
            'total' => $total,
        ])];
    }

    /**
     * The moment as the page reads it.
     */
    private static function momentOf(CarbonImmutable $moment): string
    {
        return $moment->toIso8601String();
    }

    /**
     * How many rules and files the check could not look at, in words; empty when it saw all it meant to.
     *
     * @param  PluginCoverageData  $coverage
     * @return list<string>
     */
    private static function missedOf(PluginCoverageData $coverage): array
    {
        $lines = [];

        if ($coverage->missed > 0) {
            $lines[] = trans_choice('plugins.outcomes.rules_missed', $coverage->missed);
        }

        if ($coverage->missedFiles > 0) {
            $lines[] = trans_choice('plugins.outcomes.files_missed', $coverage->missedFiles);
        }

        return $lines;
    }

    /**
     * What the run checked and who started it.
     *
     * @param  PluginCheckRun  $run
     * @return list<PluginFactData>
     */
    private function factsOf(PluginCheckRun $run): array
    {
        $commit = Option::fromValue($run->head)
            ->map(Str::substr(?, 0, self::SHORT_COMMIT));

        $starter = $this->names->nameOf($run->actor_id).' · '.$run->trigger->label();

        return [
            ...PluginFactData::listOf(__('plugins.facts.checkout'), [$this->checkoutOf($run)]),
            ...PluginFactData::listOf(__('plugins.facts.started_from'), $commit),
            ...PluginFactData::listOf(__('plugins.facts.started_by'), [$starter]),
            ...PluginFactData::listOf(__('plugins.facts.release'), [$run->release->version]),
        ];
    }

    /**
     * Whose checkout it was, with what it is called while it is still open, or that it was the project folder.
     */
    private function checkoutOf(PluginCheckRun $run): string
    {
        if ($run->checkout_scope->is(CheckoutScope::Shared)) {
            return __('plugins.checkouts.shared');
        }

        if ($run->checkout_id->isEmpty()) {
            return __('plugins.checkout.linked_folder');
        }

        $open = $this->projects->findMany(ProjectFilters::all()->only($run->project_id)->withOpenCheckouts())
            ->flatMap(static fn (ProjectContract $project): array => $project->openCheckouts())
            ->first(static fn (ProjectCheckoutContract $checkout): bool => $run->checkout_id
                ->select($checkout->id)
                ->isDefined());

        return Option::fromValue($open)
            ->map(static fn (ProjectCheckoutContract $checkout): string => __('plugins.checkouts.own_named', [
                'name' => $checkout->label(),
            ]))
            ->getOrElse(__('plugins.checkouts.own'));
    }

    /**
     * What the viewer may do with the run.
     */
    private function actionsOf(PluginCheckRun $run): PluginRunActionsData
    {
        $isOwner = $this->owners->includes($this->current->actor());
        $hasEnded = $run->state->isEnded();

        $cancelHref = ReaderActionAddress::of(CancelPluginCheckCommand::class, $run->plugin_id, [
            'run' => $run->id,
            ...ReaderActionAddress::QUIET,
        ]);

        return PluginRunActionsData::from([
            'cancelHref' => Option::when($isOwner && ! $hasEnded, $cancelHref),
            'retryHref' => Option::when(
                $isOwner && $hasEnded,
                static fn (): string => route('plugins.checks.retry', [$run->plugin_id, $run->id]),
            ),
            'checkoutHref' => Option::when(
                $isOwner && $run->isUnavailable(),
                static fn (): string => route('plugins.projects.show', [$run->plugin_id, $run->project_id]),
            ),
        ]);
    }
}
