<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Events\PluginCheckEnded;
use Domain\Plugins\Events\PluginCheckQueued;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Concerns\Api\PluginCheckRunRelationApi;
use Domain\Plugins\Resources\PluginCheckRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A manual check of a plugin on one project's checkout. Each change of state is one conditional update, so a job
 * delivered twice or a claim that ran out never gives a run a second outcome.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $release_id
 * @property string $project_id
 * @property string $checkout_id
 * @property string $actor_id
 * @property int $grant_revision
 * @property CheckRunState $state
 * @property string|null $claim
 * @property CarbonImmutable|null $claimed_until
 * @property string|null $snapshot_folder
 * @property string|null $snapshot_digest
 * @property string|null $head
 * @property array<array-key, mixed>|null $findings
 * @property array<array-key, mixed>|null $coverage
 * @property string|null $reason
 * @property CarbonImmutable|null $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $check_key
 * @property CheckTrigger $trigger
 * @property CheckoutScope $checkout_scope
 * @property-read PluginRelease $release
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfEachProject()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOfProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('plugin_check_runs')]
#[KeepsNewest(self::KEPT)]
final class PluginCheckRun extends ChildModel implements Prunable
{
    use PluginCheckRunRelationApi;

    /**
     * The key of the setting that holds how many check runs of plugins are kept.
     */
    public const string KEPT = 'plugins.check_runs_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    protected $attributes = [
        'state' => CheckRunState::Queued,
        'trigger' => CheckTrigger::Manual,
        'check_key' => '',
        'checkout_scope' => CheckoutScope::Own,
    ];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'state' => CheckRunState::class,
            'grant_revision' => 'integer',
            'claimed_until' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'findings' => 'array',
            'coverage' => 'array',
            'trigger' => CheckTrigger::class,
            'checkout_scope' => CheckoutScope::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A queued run of the choice's release on its project and checkout, under its current grant revision.
     */
    public static function queuedFor(ProjectPlugin $choice, string $actorId): self
    {
        $run = new self();

        $run->plugin_id = $choice->plugin_id;
        $run->release_id = $choice->release_id;
        $run->project_id = $choice->project_id;
        $run->checkout_id = $choice->checkout_id;
        $run->actor_id = $actorId;
        $run->grant_revision = $choice->grant_revision;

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
        $run->checkout_scope = $data->checkoutScope;

        $run->save();

        $run->raise(new PluginCheckQueued($run->plugin_id, $run->id));

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Claims the queued run, or one whose claim ran out, for the seconds given; the claim, or none when another
     * holds it or it ended.
     *
     * @return Option<string>
     */
    public function claimFor(int $seconds): Option
    {
        $claim = strtolower((string) Str::ulid());
        $now = CarbonImmutable::now();

        $claimed = self::queryUnder(Plugin::query())->whereKey($this->id)
            ->where(static fn ($query) => $query->where('state', CheckRunState::Queued)
                ->orWhere(static fn ($running) => $running->where('state', CheckRunState::Running)
                    ->where('claimed_until', '<', $now)))
            ->update([
                'state' => CheckRunState::Running,
                'claim' => $claim,
                'claimed_until' => $now->addSeconds($seconds),
            ]);

        return Option::fromValue($claim)->filter(static fn (): bool => $claimed === 1);
    }

    /**
     * Ends the run held by the claim with its one outcome from the snapshot it read, only while the plugin is still on
     * for the project under the grant revision the run started with; whether it ended.
     *
     * @param  list<array{rule: string, path: string, line: int}>  $findings
     * @param  array<string, mixed>  $coverage
     */
    public function endWith(
        string $claim,
        CheckRunState $state,
        CheckoutSnapshot $snapshot,
        array $findings,
        array $coverage,
    ): bool {
        $stillGranted = ProjectPlugin::queryUnder(Plugin::query())
            ->where('plugin_id', $this->plugin_id)
            ->where('project_id', $this->project_id)
            ->where('grant_revision', $this->grant_revision)
            ->where('state', ProjectPluginState::On)
            ->exists();

        return $stillGranted && $this->endHeld($claim, [
            'state' => $state,
            'snapshot_folder' => $snapshot->folder,
            'snapshot_digest' => $snapshot->digest(),
            'head' => $snapshot->head,
            'findings' => json_encode($findings),
            'coverage' => json_encode($coverage),
        ]);
    }

    /**
     * Ends the run held by the claim as failed for the reason; whether it ended.
     */
    public function failWith(string $claim, string $reason): bool
    {
        return $this->endHeld($claim, ['state' => CheckRunState::Failed, 'reason' => $reason]);
    }

    /**
     * Ends the queued run as failed for the reason, such as a queue that refused its job; whether it ended.
     */
    public function failQueued(string $reason): bool
    {
        return self::queryUnder(Plugin::query())->whereKey($this->id)
            ->where('state', CheckRunState::Queued)
            ->update([
                'state' => CheckRunState::Failed,
                'reason' => $reason,
                'ended_at' => CarbonImmutable::now(),
            ]) === 1;
    }

    /**
     * Cancels the run while it has not ended; whether it was cancelled.
     */
    public function cancel(): bool
    {
        $cancelled = self::queryUnder(Plugin::query())->whereKey($this->id)
            ->whereIn('state', [CheckRunState::Queued, CheckRunState::Running])
            ->update([
                'state' => CheckRunState::Cancelled,
                'claim' => null,
                'ended_at' => CarbonImmutable::now(),
            ]) === 1;

        if ($cancelled) {
            $this->raise($this->refresh()->endedEvent());
        }

        return $cancelled;
    }

    // ----------[ Relations ]----------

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

    // ----------[ Scopes ]----------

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
        $newest = $query->clone()->selectRaw('max(id)')->groupBy('project_id');

        $query->whereIn('id', $newest);
    }

    /**
     * Keeps the runs of the project, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function newestOfProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId)->latest('id');
    }

    // ----------[ Predicates ]----------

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
     * When a worker took the run, known from the end of its claim; none while it waits.
     *
     * @return Option<CarbonImmutable>
     */
    public function startedAt(): Option
    {
        return Option::fromValue($this->claimed_until)
            ->map(static fn (CarbonImmutable $until): CarbonImmutable => $until->subSeconds(RunPluginCheck::CLAIM_SECONDS));
    }

    /**
     * That the run ended, with its outcome, its findings counted and the snapshot it read, for the actor that started
     * it.
     */
    public function endedEvent(): PluginCheckEnded
    {
        $snapshotDigest = Option::fromValue($this->snapshot_digest);
        $findings = count($this->findings ?? []);

        return new PluginCheckEnded(
            $this->plugin_id,
            $this->id,
            $this->actor_id,
            $this->checkout_id,
            $this->grant_revision,
            $this->state,
            $findings,
            $snapshotDigest,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginCheckRunResource
    {
        return PluginCheckRunResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Ends the running run the claim holds with the values; whether it did.
     *
     * @param  array<string, mixed>  $values
     */
    private function endHeld(string $claim, array $values): bool
    {
        return self::queryUnder(Plugin::query())->whereKey($this->id)
            ->where('state', CheckRunState::Running)
            ->where('claim', $claim)
            ->update([...$values, 'claim' => null, 'ended_at' => CarbonImmutable::now()]) === 1;
    }
}
