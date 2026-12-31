<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Data\SkippedRuleData;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Dto\ScanStep;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\CheckWaitReason;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Enums\ScanStage;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Events\PluginCheckQueued;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginCheckRunRelationApi;
use Domain\Plugins\Models\Concerns\ComparesFindings;
use Domain\Plugins\Models\Concerns\WorksInFolder;
use Domain\Plugins\Resources\PluginCheckRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A manual check of a plugin in one folder of a project. Each change of state is one conditional update, so a job
 * delivered twice or a claim that ran out never gives a run a second outcome.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $release_id
 * @property string $project_id
 * @property ClearableOption<string> $checkout_id
 * @property string $actor_id
 * @property int $grant_revision
 * @property CheckRunState $state
 * @property string|null $claim
 * @property CarbonImmutable|null $claimed_until
 * @property string|null $snapshot_folder
 * @property string|null $snapshot_digest
 * @property string|null $head
 * @property CheckCoverageData $coverage
 * @property string|null $reason
 * @property CarbonImmutable|null $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $check_key
 * @property CheckTrigger $trigger
 * @property CheckoutScope $checkout_scope
 * @property CarbonImmutable|null $started_at
 * @property int $files_checked
 * @property int $files_total
 * @property-read int|null $findings_count
 * @property string|null $scope
 * @property array<array-key, mixed>|null $gone
 * @property RunReach $reach
 * @property ClearableOption<CheckWaitReason> $waits_for
 * @property int $claims
 * @property ClearableOption<ScanStage> $stage
 * @property int $stage_percentage
 * @property array<array-key, mixed>|null $snapshot_dirty
 * @property-read Collection<int, PluginFinding> $findings
 * @property-read PluginRelease $release
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> beforeGrant(int $revision)
 * @method static \App\Engine\Domains\ModelQuery<static> beforeRun(self $run)
 * @method static \App\Engine\Domains\ModelQuery<static> cancellable()
 * @method static \App\Engine\Domains\ModelQuery<static> claimable(\Carbon\CarbonImmutable $now)
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forCheckKey(string $checkKey)
 * @method static \App\Engine\Domains\ModelQuery<static> forChecks()
 * @method static \App\Engine\Domains\ModelQuery<static> forFolderSearch()
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> forWholeProject()
 * @method static \App\Engine\Domains\ModelQuery<static> forWorkingFolder(\Domain\Plugins\Dto\WorkingFolder $workingFolder)
 * @method static \App\Engine\Domains\ModelQuery<static> heldUntilBefore(\Carbon\CarbonImmutable $now)
 * @method static \App\Engine\Domains\ModelQuery<static> missingFiles()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfEachProject()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> queued()
 * @method static \App\Engine\Domains\ModelQuery<static> replaced()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingSince(\Carbon\CarbonImmutable $since)
 * @method static \App\Engine\Domains\ModelQuery<static> withResult()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('plugin_check_runs')]
final class PluginCheckRun extends ChildModel implements Prunable
{
    use ComparesFindings;
    use PluginCheckRunRelationApi;
    use WorksInFolder;

    /**
     * The reason of a run whose plugin was switched off or given other access before it ended.
     */
    public const string GRANT_CHANGED = 'grant-changed';

    /**
     * The reason of a run whose checker broke off, or that no worker brought to an end.
     */
    public const string CHECKER_FAILED = 'checker-failed';

    /**
     * The reason of a check whose release brings no image to scan with.
     */
    public const string NEEDS_UPDATE = 'needs-update';

    /**
     * How often a worker may take a run whose worker before it was lost.
     */
    private const int MOST_CLAIMS = 3;

    /**
     * Why a search ended without folders.
     */
    public const string NO_FOLDERS = 'no-folders';

    /**
     * The key of the setting that holds how many check runs of plugins are kept.
     */
    public const string KEPT = 'plugins.check_runs_kept';

    /**
     * How many are kept unless a user says otherwise. One check of a whole project can hold thousands of findings.
     */
    public const int KEPT_DEFAULT = 200;

    /**
     * How many findings one write holds.
     */
    private const int FINDINGS_PER_WRITE = 1000;

    protected $attributes = [
        'checkout_id' => Option::NONE,
        'state' => CheckRunState::Queued,
        'trigger' => CheckTrigger::Manual,
        'check_key' => '',
        'checkout_scope' => CheckoutScope::Own,
        'files_checked' => 0,
        'files_total' => 0,
        'stage' => Option::NONE,
        'stage_percentage' => 0,
        'findings_count' => 0,
        'claims' => 0,
    ];

    /**
     * What the check looked at, and how often a worker took it, is internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['scope', 'gone', 'reach', 'claims', 'stage', 'stage_percentage'];

    /**
     * @return array<string, string>
     *
     * @column coverage \Domain\Plugins\Data\CheckCoverageData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'state' => CheckRunState::class,
            'checkout_id' => ClearableOption::class,
            'grant_revision' => 'integer',
            'claimed_until' => 'immutable_datetime',
            'claims' => 'integer',
            'started_at' => 'immutable_datetime',
            'files_checked' => 'integer',
            'files_total' => 'integer',
            'stage' => ClearableOption::asCast(ScanStage::class),
            'stage_percentage' => 'integer',
            'ended_at' => 'immutable_datetime',
            'findings_count' => 'integer',
            'coverage' => CheckCoverageData::class.':default',
            'waits_for' => ClearableOption::asCast(CheckWaitReason::class),
            'gone' => 'array',
            'snapshot_dirty' => 'array',
            'trigger' => CheckTrigger::class,
            'reach' => RunReach::class,
            'checkout_scope' => CheckoutScope::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A queued run of the choice's release in the folder it works in, under its current grant revision, over the changes
     * or the whole project, for what set it off.
     */
    public static function createFor(
        ProjectPlugin $choice,
        string $actorId,
        RunReach $reach,
        CheckTrigger $trigger = CheckTrigger::Manual,
    ): self {
        $run = new self();

        $run->plugin_id = $choice->plugin_id;
        $run->release_id = $choice->release_id;
        $run->project_id = $choice->project_id;
        $run->checkout_id = $choice->checkout_id;
        $run->actor_id = $actorId;
        $run->grant_revision = $choice->grant_revision;
        $run->reach = $reach;
        $run->trigger = $trigger;

        $run->save();

        $run->raise(new PluginCheckQueued($run->plugin_id, $run->id));

        return $run;
    }

    /**
     * A queued run of one check of the choice's release, started by an agent's edits in the checkout, with the id the
     * state that waits for it chose.
     */
    public static function scheduledFor(ProjectPlugin $choice, ScheduleAdvisoryCheckData $data, string $actorId): self
    {
        $run = new self();

        $run->id = strtolower($data->runId);
        $run->plugin_id = $choice->plugin_id;
        $run->release_id = $choice->release_id;
        $run->project_id = $choice->project_id;
        $run->checkout_id = $choice->checkout_id;
        $run->actor_id = $actorId;
        $run->grant_revision = $choice->grant_revision;
        $run->check_key = $data->checkKey;
        $run->trigger = CheckTrigger::Edits;
        $run->reach = RunReach::Changes;
        $run->checkout_scope = $data->checkoutScope;

        $run->save();

        $run->raise(new PluginCheckQueued($run->plugin_id, $run->id));

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * A queued run that checks the same as this one that ended: its check, its reach and the changes it looks at. It is
     * of the release and the grant the choice has now.
     */
    public function createSuccessor(ProjectPlugin $choice, string $actorId): self
    {
        $this->assertEnded();

        $run = new self();

        $run->plugin_id = $choice->plugin_id;
        $run->release_id = $choice->release_id;
        $run->project_id = $choice->project_id;
        $run->checkout_id = $choice->checkout_id;
        $run->actor_id = $actorId;
        $run->grant_revision = $choice->grant_revision;
        $run->reach = $this->reach;
        $run->check_key = $this->check_key;
        $run->checkout_scope = $this->checkout_scope;
        $run->trigger = CheckTrigger::Manual;

        $run->save();

        $run->raise(new PluginCheckQueued($run->plugin_id, $run->id));

        return $run;
    }

    /**
     * Claims the queued run, or one whose claim ran out, for the seconds given; the claim, or none when another
     * holds it or it ended.
     *
     * @param  int  $seconds
     * @return Option<string>
     */
    public function claimFor(int $seconds): Option
    {
        $claim = strtolower((string) Str::ulid());
        $now = CarbonImmutable::now();

        $claimed = self::queryUnder(Plugin::query())->whereKey($this->id)
            ->where(static fn (Builder $runs): Builder => $runs->claimable($now))
            ->update([
                'state' => CheckRunState::Running,
                'waits_for' => null,
                'claim' => $claim,
                'claimed_until' => $now->addSeconds($seconds),
                'claims' => new Expression('claims + 1'),
                'started_at' => $now,
                'files_checked' => 0,
                'files_total' => 0,
                'stage' => null,
                'stage_percentage' => 0,
            ]);

        return Option::fromValue($claim)->filter(static fn (): bool => $claimed === 1);
    }

    /**
     * Keeps how many of its files the run held by the claim checked so far, and holds it for the seconds given from now
     * on; whether the claim still held it.
     *
     * @param  string  $claim
     * @param  int  $checked
     * @param  int  $total
     * @param  int  $seconds
     * @param  Option<ScanStep>  $step  none for a checker that names no stage
     * @return bool
     */
    public function advance(string $claim, int $checked, int $total, int $seconds, Option $step = new None()): bool
    {
        return $this->updateHeld($claim, [
            'files_checked' => $checked,
            'files_total' => $total,
            'stage' => $step->map(static fn (ScanStep $step): ScanStage => $step->stage)->getOrElse(null),
            'stage_percentage' => $step->map(static fn (ScanStep $step): int => $step->percentage)->getOrElse(0),
            'claimed_until' => CarbonImmutable::now()->addSeconds($seconds),
        ]);
    }

    /**
     * The stage the run is on, as a page says it; none for one that does not run or names none.
     *
     * @return Option<string>
     */
    public function stageLabel(): Option
    {
        return $this->stage
            ->filter(fn (): bool => $this->state->is(CheckRunState::Running))
            ->map(fn (ScanStage $stage): string => $stage->label($this->stage_percentage));
    }

    /**
     * How many files the run judges, as a page says it; none before its files are known.
     *
     * @return Option<string>
     */
    public function filesLabel(): Option
    {
        return Option::when($this->files_total > 0, fn (): string => $this->reach->filesLabel($this->files_total));
    }

    /**
     * Adds the findings of the ended run, in the order of the report.
     *
     * @param  list<ReportedFinding>  $findings
     */
    public function addFindings(array $findings): void
    {
        $identities = self::identitiesOf($findings);
        $values = array_map($this->findingValuesOf(...), array_keys($findings), $findings, $identities);

        foreach (array_chunk($values, self::FINDINGS_PER_WRITE) as $chunk) {
            $this->findings()->insert($chunk);
        }

        self::queryUnder(Plugin::query())->whereKey($this->id)->update(['findings_count' => count($findings)]);
    }

    /**
     * Says what the queued run waits for.
     */
    public function waitFor(CheckWaitReason $wait): void
    {
        self::queryUnder(Plugin::query())->whereKey($this->id)->queued()->update(['waits_for' => $wait]);
    }

    /**
     * Ends the queued run as failed for the reason, such as a queue that refused its job; whether it ended. Raises the
     * event for it.
     */
    public function failQueued(string $reason): bool
    {
        $isEnded = self::queryUnder(Plugin::query())->whereKey($this->id)
            ->queued()
            ->update([
                'state' => CheckRunState::Failed,
                'waits_for' => null,
                'reason' => $reason,
                'ended_at' => CarbonImmutable::now(),
            ]) === 1;

        return $this->raiseEndWhen($isEnded);
    }

    /**
     * Cancels the run while it has not ended; whether it was cancelled. Raises the event for it.
     */
    public function cancel(): bool
    {
        $isEnded = self::queryUnder(Plugin::query())->whereKey($this->id)
            ->cancellable()
            ->update([
                'state' => CheckRunState::Cancelled,
                'waits_for' => null,
                'claim' => null,
                'ended_at' => CarbonImmutable::now(),
            ]) === 1;

        return $this->raiseEndWhen($isEnded);
    }

    // ----------[ Relations ]----------

    /**
     * What the check found.
     *
     * @return HasMany<PluginFinding, $this>
     */
    public function findings(): HasMany
    {
        return $this->hasMany(PluginFinding::class, 'run_id');
    }

    /**
     * @return BelongsTo<PluginRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(PluginRelease::class, 'release_id');
    }

    /**
     * @return BelongsTo<Plugin, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Ends the run held by the claim with its one outcome from the snapshot it read, only while the plugin is still on
     * for the project under the grant revision the run started with; whether it ended. Raises the event for it.
     *
     * @param  string  $claim
     * @param  CheckoutSnapshot  $snapshot
     * @param  CheckReport  $report
     * @return bool
     */
    public function endWith(string $claim, CheckoutSnapshot $snapshot, CheckReport $report): bool
    {
        $outcome = [
            'state' => $report->state,
            'snapshot_folder' => $snapshot->folder,
            'snapshot_digest' => $snapshot->digest(),
            'head' => $snapshot->head,
            'snapshot_dirty' => json_encode($snapshot->dirty, JSON_INVALID_UTF8_SUBSTITUTE),
            'coverage' => $report->coverage->toJson(),
            'scope' => $report->scope->getOrElse(null),
        ];

        if (! $this->isStillGranted()) {
            return false;
        }

        $isEnded = $this->getConnection()->transaction(fn (): bool => $this->endHeldWith($claim, $outcome, $report));

        return $this->raiseEndWhen($isEnded);
    }

    /**
     * Ends the run held by the claim as failed for the reason; whether it ended. Raises the event for it.
     */
    public function failWith(string $claim, string $reason): bool
    {
        $isEnded = $this->endHeld($claim, [
            'state' => CheckRunState::Failed,
            'reason' => $reason,
        ]);

        return $this->raiseEndWhen($isEnded);
    }

    /**
     * Whether the run is queued and reads the linked folder, whose files have to come from a machine.
     */
    public function isWaitingForFolder(): bool
    {
        return $this->state->is(CheckRunState::Queued) && $this->checkout_id->isEmpty();
    }

    /**
     * Whether worker after worker lost the run, so no other takes it.
     */
    public function isGivenUp(): bool
    {
        return $this->claims >= self::MOST_CLAIMS;
    }

    /**
     * Whether the plugin is still on for the project under the grant revision the run started with.
     */
    public function isStillGranted(): bool
    {
        return ProjectPlugin::queryUnder(Plugin::query())
            ->onUnderGrant($this->plugin_id, $this->project_id, $this->grant_revision)
            ->exists();
    }

    /**
     * Whether the run failed because its checkout could not be read at all, such as one without Git.
     */
    public function isUnavailable(): bool
    {
        $reasons = [SnapshotResult::Unavailable->value, SnapshotResult::UnsupportedSource->value];

        return $this->state->is(CheckRunState::Failed) && in_array($this->reason, $reasons, true);
    }

    // ----------[ Getters ]----------

    /**
     * The first reason its run gives for not having read everything, as it was written; none without one.
     *
     * @return Option<string>
     */
    public function firstReason(): Option
    {
        $coverage = $this->coverage;
        $ofFiles = Option::fromValue($coverage->missedFiles()->keys()->first())->map(strval(...));
        $ofRules = $coverage->missedRules()->flatMap(self::reasonsOf(...));

        return $this->waits_for->map(static fn (CheckWaitReason $wait): string => $wait->value)
            ->orElse(Option::fromValue($this->reason))
            ->orElse($coverage->reason)
            ->orElse($ofFiles)
            ->orElse(Option::fromValue($ofRules->first()));
    }

    /**
     * The checked paths on one page, with the total number of matching paths.
     *
     * @param  int  $offset
     * @param  int  $limit
     * @param  Option<string>  $folder
     * @return array{items: list<string>, total: int}
     */
    public function checkedFilePage(int $offset, int $limit, Option $folder = new None()): array
    {
        $plugin = Plugin::query()->whereKey($this->plugin_id);
        $query = self::queryUnder($plugin)->whereKey($this->id)->toBase();

        foreach ($folder as $name) {
            $prefix = $name.'/';

            $checked = $query->raw(<<<'SQL'
                lateral jsonb_array_elements_text((coverage->'files')::jsonb)
                with ordinality as checked_files(path, position)
                SQL);

            $matching = $query->crossJoin($checked)->whereRaw('starts_with(checked_files.path, ?)', [$prefix]);
            $total = $matching->count();
            $items = $matching->orderBy('position')->offset($offset)->limit($limit)->pluck('path')->map(strval(...));

            return [
                'items' => $items->values()->all(),
                'total' => $total,
            ];
        }

        $end = $offset + $limit - 1;

        $page = $query->selectRaw(<<<'SQL'
            coalesce(jsonb_array_length((coverage->'files')::jsonb), 0) as total,
            jsonb_path_query_array((coverage->'files')::jsonb, '$[$first to $last]',
                jsonb_build_object('first', ?::integer, 'last', ?::integer)) as items
            SQL, [$offset, $end])->firstOrFail();

        $items = json_decode((string) ($page->items ?? '[]'), associative: true, flags: JSON_THROW_ON_ERROR);

        return [
            'items' => array_values(array_map(strval(...), $items)),
            'total' => (int) $page->total,
        ];
    }

    /**
     * The plugin in the project of the run; none once the plugin is deleted.
     *
     * @return Option<ProjectPlugin>
     */
    public function findProjectPlugin(): Option
    {
        $plugins = Plugin::query()->whereKey($this->plugin_id);

        return ProjectPlugin::queryUnder($plugins)->forProject($this->project_id)->option();
    }

    /**
     * What an owner approves now for a review of the run; none once the grant it ran with is no longer the project's.
     *
     * @return Option<ReviewConsentData>
     */
    public function reviewConsent(): Option
    {
        return ProjectPlugin::queryUnder(Plugin::query())
            ->onUnderGrant($this->plugin_id, $this->project_id, $this->grant_revision)
            ->option()
            ->flatMap(static fn (ProjectPlugin $choice): Option => $choice->reviewConsent());
    }

    /**
     * The commit the last check of the whole project before this run read; none while no such check ended well.
     *
     * @return Option<string>
     */
    public function lastWholeHead(): Option
    {
        return self::queryUnder(Plugin::query())
            ->forWorkingFolder($this->workingFolder())
            ->beforeRun($this)
            ->forWholeProject()
            ->withResult()
            ->newestFirst()
            ->option()
            ->flatMap(static fn (self $run): Option => Option::fromValue($run->head));
    }

    /**
     * The runs that ended, but the newest of each plugin in each project: that one shows how the plugin stands there.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::queryUnder(Plugin::query())->ended()->replaced()->newestFirst();
    }

    /**
     * When a worker took the run; none while it waits.
     *
     * @return Option<CarbonImmutable>
     */
    public function startedAt(): Option
    {
        return Option::fromValue($this->started_at);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginCheckRunResource
    {
        return PluginCheckRunResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a run that has not ended yet.
     */
    private function assertEnded(): void
    {
        if (! $this->state->isEnded()) {
            throw PluginRefused::runNotEnded();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Raises that the run ended when it did, with its outcome, its findings counted and the snapshot it read, for the
     * actor that started it; whether it did.
     */
    private function raiseEndWhen(bool $isEnded): bool
    {
        if (! $isEnded) {
            return false;
        }

        $this->refresh();

        $this->raise(new PluginCheckEnded(
            $this->plugin_id,
            $this->id,
            $this->actor_id,
            $this->grant_revision,
            $this->state,
            $this->findings_count,
            $this->checkout_id,
            Option::fromValue($this->snapshot_digest),
        ));

        return true;
    }

    /**
     * Ends the running run the claim holds with its outcome and its findings, those compared with the ones of the check
     * before it; whether it did.
     *
     * @param  string  $claim
     * @param  array<string, mixed>  $outcome
     * @param  CheckReport  $report
     * @return bool
     */
    private function endHeldWith(string $claim, array $outcome, CheckReport $report): bool
    {
        if (! $this->endHeld($claim, $outcome)) {
            return false;
        }

        $this->addFindings($report->findings);

        foreach ($report->scope as $scope) {
            $this->compareWithin($scope);
        }

        return true;
    }

    /**
     * The finding as it is stored, at its place in the report.
     *
     * @param  int  $position
     * @param  ReportedFinding  $finding
     * @param  string  $identity
     * @return array<string, int|string>
     */
    private function findingValuesOf(int $position, ReportedFinding $finding, string $identity): array
    {
        return [
            'id' => strtolower((string) Str::ulid()),
            'run_id' => $this->id,
            'position' => $position,
            'rule' => $finding->rule,
            'path' => $finding->path,
            'line' => max(0, $finding->line),
            'text' => $finding->text,
            'identity' => $identity,
        ];
    }

    /**
     * Ends the running run the claim holds with the values; whether it did.
     *
     * @param  string  $claim
     * @param  array<string, mixed>  $values
     * @return bool
     */
    private function endHeld(string $claim, array $values): bool
    {
        return $this->updateHeld($claim, [
            ...$values,
            'claim' => null,
            'ended_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Writes the values to the running run while the claim holds it; whether it did.
     *
     * @param  string  $claim
     * @param  array<string, mixed>  $values
     * @return bool
     */
    private function updateHeld(string $claim, array $values): bool
    {
        return self::queryUnder(Plugin::query())->whereKey($this->id)
            ->where('state', CheckRunState::Running)
            ->where('claim', $claim)
            ->update($values) === 1;
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the runs to those a worker may claim: one in the line, or one whose worker did not come back in time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $now
     */
    #[Scope]
    protected function claimable(Builder $query, CarbonImmutable $now): void
    {
        $query->where('state', CheckRunState::Queued)
            ->orWhere(static fn (Builder $running) => $running->where('state', CheckRunState::Running)
                ->where('claimed_until', '<', $now));
    }

    /**
     * Limits the runs to those that ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->whereNotNull('ended_at');
    }

    /**
     * Limits the runs to those that read the whole project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forWholeProject(Builder $query): void
    {
        $query->where('reach', RunReach::Project);
    }

    /**
     * Limits the runs to the earlier ones of the same check of the same plugin.
     *
     * @param  Builder<self>  $query
     * @param  self  $run
     */
    #[Scope]
    protected function beforeRun(Builder $query, self $run): void
    {
        $query->where('plugin_id', $run->plugin_id)->where('check_key', $run->check_key)->where('id', '<', $run->id);
    }

    /**
     * Limits the runs to those that ended with a report on everything they read.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withResult(Builder $query): void
    {
        $query->whereIn('state', CheckRunState::COMPLETE_REPORT_STATES);
    }

    /**
     * Limits the runs to those before the last one of the same plugin in the same project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replaced(Builder $query): void
    {
        $query->whereExists(
            static fn (Query\Builder $later) => $later->from('plugin_check_runs as later')
                ->whereColumn('later.plugin_id', 'plugin_check_runs.plugin_id')
                ->whereColumn('later.project_id', 'plugin_check_runs.project_id')
                ->whereColumn('later.id', '>', 'plugin_check_runs.id'),
        );
    }

    /**
     * Orders the runs newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the runs to the newest one of each project.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function newestOfEachProject(Builder $query): void
    {
        $newest = $query->clone()->forChecks()->selectRaw('max(id)')->groupBy('project_id');

        $query->whereIn('id', $newest);
    }

    /**
     * Keeps the checks of the project, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function newestOfProject(Builder $query, string $projectId): void
    {
        $query->forProject($projectId)->forChecks()->latest('id');
    }

    /**
     * Keeps the runs that check files, without the searches for the folders of a project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forChecks(Builder $query): void
    {
        $query->whereNot('reach', RunReach::Folders);
    }

    /**
     * Keeps the searches for the folders of a project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forFolderSearch(Builder $query): void
    {
        $query->where('reach', RunReach::Folders);
    }

    /**
     * Keeps the runs no worker took yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function queued(Builder $query): void
    {
        $query->where('state', CheckRunState::Queued);
    }

    /**
     * Keeps the runs that did not end yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * Keeps the runs that wait for the files of a linked folder.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function missingFiles(Builder $query): void
    {
        $query->whereNotNull('waits_for');
    }

    /**
     * Keeps the queued runs that wait for the files of a linked folder, and those made before then.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $since
     */
    #[Scope]
    protected function waitingSince(Builder $query, CarbonImmutable $since): void
    {
        $query->queued()->where(
            static fn (Builder $waiting): Builder => $waiting->missingFiles()->orWhere('created_at', '<', $since),
        );
    }

    /**
     * Keeps the runs whose worker held them until before then, so it is lost.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $now
     */
    #[Scope]
    protected function heldUntilBefore(Builder $query, CarbonImmutable $now): void
    {
        $query->where('state', CheckRunState::Running)->where('claimed_until', '<', $now);
    }

    /**
     * Keeps the runs of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the runs of the check with the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $checkKey
     */
    #[Scope]
    protected function forCheckKey(Builder $query, string $checkKey): void
    {
        $query->where('check_key', $checkKey);
    }

    /**
     * Keeps the runs that were started for the actor's edits.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActorId(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Keeps the runs that can still be cancelled: those that wait and those that run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function cancellable(Builder $query): void
    {
        $query->whereIn('state', [CheckRunState::Queued, CheckRunState::Running]);
    }

    /**
     * Keeps the runs that started under an earlier revision of the project's grant.
     *
     * @param  Builder<self>  $query
     * @param  int  $revision
     */
    #[Scope]
    protected function beforeGrant(Builder $query, int $revision): void
    {
        $query->where('grant_revision', '<', $revision);
    }

    /**
     * The reason the rule was skipped, when it gives one.
     *
     * @param  SkippedRuleData  $skipped
     * @return list<string>
     */
    private static function reasonsOf(SkippedRuleData $skipped): array
    {
        return [...$skipped->reason];
    }
}
