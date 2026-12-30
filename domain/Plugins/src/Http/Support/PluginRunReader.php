<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\JournalProcessSupervisor;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStage;
use App\Http\Actions\ReaderActionAddress;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Data\CheckProgressData;
use Domain\Plugins\Data\PluginCheckLineData;
use Domain\Plugins\Data\PluginFactData;
use Domain\Plugins\Data\PluginOutcomeData;
use Domain\Plugins\Data\PluginRunActionsData;
use Domain\Plugins\Data\PluginRunPageData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\FindingTaskReader;
use Domain\Plugins\Support\FolderCopySupervisor;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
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

    /**
     * How many of the last checks are named.
     */
    private const int RUNS_NAMED = 4;

    public function __construct(
        private RunReportReader $reports,
        private FindingTaskReader $tasks,
        private CurrentActor $current,
        private JournalOwners $owners,
        private ActorNameReader $names,
        private ProjectsApi $projects,
        private JournalProcessSupervisor $processes,
        private PluginRunReviewReader $reviews,
        private FolderCopySupervisor $copies,
    ) {}

    /**
     * The page of the run.
     */
    public function read(PluginCheckRun $run): PluginRunPageData
    {
        return PluginRunPageData::from([
            'pluginId' => $run->plugin_id,
            'runId' => $run->id,
            'outcome' => $this->outcomeOf($run),
            'times' => [
                'queuedAt' => $run->created_at,
                'startedAt' => $run->startedAt()->map(self::momentOf(...)),
                'endedAt' => Option::fromValue($run->ended_at)->map(self::momentOf(...)),
            ],
            'progress' => Option::when(
                $run->files_total > 0,
                static fn (): CheckProgressData => CheckProgressData::of($run->files_checked, $run->files_total),
            ),
            'stage' => $run->stageLabel(),
            'copyPercentage' => $this->copyPercentageOf($run),
            'rules' => $this->reports->rulesOf($run),
            'files' => $this->reports->filesOf($run),
            'missedFolders' => $this->reports->missedFoldersOf($run),
            'coverage' => $this->reports->coverageOf($run),
            'lastChecks' => $this->lastRunsOf($run),
            'facts' => $this->factsOf($run),
            'details' => [
                ...PluginFactData::listOf(__('plugins.facts.snapshot'), Option::fromValue($run->snapshot_digest)),
                ...PluginFactData::listOf(__('plugins.facts.commit'), Option::fromValue($run->head)),
                ...PluginFactData::listOf(__('plugins.facts.checkout'), $run->checkout_id),
                ...PluginFactData::listOf(__('plugins.facts.check'), [$run->id]),
                ...PluginFactData::listOf(__('plugins.facts.work'), $run->coverage->work),
            ],
            'actions' => $this->actionsOf($run),
        ]);
    }

    /**
     * The run and those before it in its project that read as much and ended with a result, the newest first; empty for a run that did
     * not pass.
     *
     * @param  PluginCheckRun  $run
     * @return list<PluginCheckLineData>
     */
    private function lastRunsOf(PluginCheckRun $run): array
    {
        if (! $run->state->is(CheckRunState::Passed)) {
            return [];
        }

        return $run->root->checkRuns()
            ->newestOfProject($run->project_id)
            ->where('reach', $run->reach)
            ->withResult()
            ->where('id', '<=', $run->id)
            ->limit(self::RUNS_NAMED)
            ->get()
            ->toBase()
            ->map(static fn (PluginCheckRun $ended): PluginCheckLineData => PluginCheckLineData::from([
                'id' => $ended->id,
                'at' => $ended->ended_at ?? $ended->created_at,
                'count' => $ended->findings_count,
                'href' => route('plugins.checks.show', [$ended->plugin_id, $ended->id]),
            ]))
            ->values()
            ->all();
    }

    /**
     * How the run stands, with why it fell short, or with its place while it waits in the line.
     */
    private function outcomeOf(PluginCheckRun $run): PluginOutcomeData
    {
        $queuedLabel = $this->queuedLabelOf($run);

        return PluginOutcomeData::from([
            'state' => $run->state,
            'isUnavailable' => $run->isUnavailable(),
            'label' => $queuedLabel->getOrCall(static fn (): string => StateLabelData::fromPluginCheckRun($run)->label),
            'isPartial' => $this->reports->isPartial($run),
            'reason' => $this->reports->reasonOf($run)->filter(static fn (): bool => $queuedLabel->isEmpty()),
        ]);
    }

    /**
     * The place of the run in the line of processes; none for one that waits for its files, runs or ended.
     *
     * @param  PluginCheckRun  $run
     * @return Option<string>
     */
    private function queuedLabelOf(PluginCheckRun $run): Option
    {
        if ($run->state->isNot(CheckRunState::Queued)) {
            return new None();
        }

        return $this->processes->observationOf(CheckLine::workOf($run))
            ->filter(static fn (ProcessObservation $process): bool => $process->stage()->is(ProcessStage::Queued))
            ->map(static fn (ProcessObservation $process): string => $process->queuedLabel());
    }

    /**
     * The moment as the page reads it.
     */
    private static function momentOf(CarbonImmutable $moment): string
    {
        return $moment->toIso8601String();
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

        $starter = $this->names->nameOrGone($run->actor_id).' · '.$run->trigger->label();

        return [
            ...PluginFactData::listOf(__('plugins.facts.checkout'), [$this->checkoutOf($run)]),
            ...PluginFactData::listOf(__('plugins.facts.started_from'), $commit),
            ...PluginFactData::listOf(__('plugins.facts.started_by'), [$starter]),
            ...PluginFactData::listOf(__('plugins.facts.reach'), [$run->reach->label()]),
            ...PluginFactData::listOf(__('plugins.facts.languages'), $run->coverage->languageLines()),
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
            'projectHref' => Option::when(
                $isOwner,
                static fn (): string => route('plugins.projects.show', [$run->plugin_id, $run->project_id]),
            ),
            'reviewHref' => $this->reviews->startHrefOf($run),
            'canGive' => $isOwner && $this->tasks->writer()->isDefined(),
            'checkoutHref' => Option::when(
                $isOwner && $run->isUnavailable(),
                static fn (): string => route('plugins.projects.show', [$run->plugin_id, $run->project_id]),
            ),
        ]);
    }

    /**
     * How far the folder is copied, while the run waits for it.
     *
     * @param  PluginCheckRun  $run
     * @return Option<int>
     */
    private function copyPercentageOf(PluginCheckRun $run): Option
    {
        if (! $run->isWaitingForFolder()) {
            return new None();
        }

        return $this->copies->percentageOf($run->project_id);
    }
}
