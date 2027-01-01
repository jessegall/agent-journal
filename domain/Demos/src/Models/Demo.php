<?php

declare(strict_types=1);

namespace Domain\Demos\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Carbon\CarbonImmutable;
use Domain\Demos\Data\DemoContainersData;
use Domain\Demos\Data\DemoFailureData;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Enums\DemoDataChoice;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoStartCause;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStep;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Events\DemoEvent;
use Domain\Demos\Events\DemoRunChanged;
use Domain\Demos\Events\DemoRunFailed;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Resources\DemoResource;
use Domain\Demos\Support\DemoAccess;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A demo of one commit of a project, and its newest run.
 *
 * @property string $id
 * @property string $project_id
 * @property string $actor_id
 * @property string $commit
 * @property string $name
 * @property string $file
 * @property string $service
 * @property int $port
 * @property DemoDataChoice $data
 * @property string $slug
 * @property string $host_name
 * @property DemoState $state
 * @property DemoStep $step
 * @property int $run_number
 * @property DemoStopReason|null $stop_reason
 * @property DemoFailure|null $failure
 * @property string|null $failure_detail
 * @property string|null $app_container_id
 * @property string|null $relay_container_id
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $last_activity_at
 * @property CarbonImmutable|null $deadline_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $source_bytes
 *
 * @method static \App\Engine\Domains\ModelQuery<static> due(\Carbon\CarbonImmutable $now)
 * @method static \App\Engine\Domains\ModelQuery<static> forCommit(string $projectId, string $commit)
 * @method static \App\Engine\Domains\ModelQuery<static> largest()
 * @method static \App\Engine\Domains\ModelQuery<static> live()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> occupying()
 * @method static \App\Engine\Domains\ModelQuery<static> onHost(string $hostName)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withSlug(string $slug)
 *
 * @mixin \Eloquent
 */
#[Table('demos')]
#[ReloadSignal(DemoEvent::class)]
final class Demo extends RootModel
{
    /**
     * The most demos of one project that one change of the project touches.
     */
    private const int ALL_OF_PROJECT = 200;

    public const int QUIET_MINUTES = 5;

    public const int MAXIMUM_RUN_HOURS = 8;

    public const int READY_SECONDS = 60;

    /**
     * The seconds after its last use in which a run counts as running and not yet as idle.
     */
    private const int RUNNING_SECONDS = 90;

    /**
     * A use within these seconds of the kept one is not written again.
     */
    private const int USE_WRITE_SECONDS = 15;

    /**
     * The seconds after which a removal that did not end is tried again.
     */
    private const int CLEANUP_RETRY_SECONDS = 60;

    /**
     * The most all saved copies and logs of demos take on the disk.
     */
    private const int DISK_BYTES_LIMIT = 8 * 1024 ** 3;

    private const int LOG_BYTES = 1024 ** 2;

    /**
     * The most demos a refusal for the disk names.
     */
    private const int NAMED_LIMIT = 5;

    /**
     * How many of the largest demos are looked at for those the actor may see.
     */
    private const int LOOKED_AT_LIMIT = 50;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'state' => DemoState::Made,
        'step' => DemoStep::Waiting,
        'run_number' => 0,
        'source_bytes' => 0,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'data' => DemoDataChoice::class,
            'state' => DemoState::class,
            'step' => DemoStep::class,
            'stop_reason' => DemoStopReason::class,
            'failure' => DemoFailure::class,
            'started_at' => 'immutable_datetime',
            'last_activity_at' => 'immutable_datetime',
            'deadline_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Gives the demo of the project and commit, made now when there is none.
     *
     * @param  Actor  $actor
     * @param  string  $projectId
     * @param  MakeDemoData  $data
     * @param  int  $sourceBytes
     * @param  DemoAccess  $access
     * @return self
     *
     * @throws DemoRefused when the demo there is has other settings, or a new one takes all demos over their share
     */
    public static function create(
        Actor $actor,
        string $projectId,
        MakeDemoData $data,
        int $sourceBytes,
        DemoAccess $access,
    ): self {
        $existing = self::query()->forCommit($projectId, $data->commit)->option();

        foreach ($existing as $demo) {
            throw_unless($demo->isMadeOf($data), DemoRefused::differs($demo->id));

            return $demo;
        }

        self::assertFits($actor, $sourceBytes, $access);

        $demo = new self();

        $demo->fillFromData($data);

        $demo->project_id = $projectId;
        $demo->source_bytes = $sourceBytes;
        $demo->actor_id = $actor->actorId();
        $demo->slug = self::freeSlug($data->name);
        $demo->host_name = self::freeHostName($data->name);

        $demo->save();

        return $demo;
    }

    // ----------[ Mutations ]----------

    /**
     * Starts a new run when the one who asks may start the demo from where it stands.
     *
     * @param  DemoStartCause  $cause
     *
     * @throws DemoRefused when the demo is deleted
     */
    public function start(DemoStartCause $cause): void
    {
        throw_if($this->state->is(DemoState::Deleted), DemoRefused::wrongState());

        if (! $this->isStartableBy($cause)) {
            return;
        }

        $now = CarbonImmutable::now();

        $this->run_number++;
        $this->state = DemoState::Starting;
        $this->step = DemoStep::Starting;
        $this->stop_reason = null;
        $this->failure = null;
        $this->failure_detail = null;
        $this->started_at = $now;
        $this->last_activity_at = null;
        $this->deadline_at = $now->addSeconds(self::READY_SECONDS);

        $this->saveAndAnnounce();
    }

    /**
     * Notes that the app of the run is being checked.
     */
    public function check(DemoRunData $data): void
    {
        if (! $this->isStartingRun($data->runNumber)) {
            return;
        }

        $this->step = DemoStep::Checking;

        $this->saveAndAnnounce();
    }

    /**
     * Keeps the ids of the containers of the run, also when it was stopped while they were made.
     */
    public function keepContainers(DemoContainersData $data): void
    {
        if ($data->runNumber !== $this->run_number) {
            return;
        }

        $this->app_container_id = $data->appContainerId;
        $this->relay_container_id = $data->relayContainerId->getOrElse(null);

        if (! $this->isLive()) {
            $this->deadline_at = CarbonImmutable::now();
        }

        $this->save();
    }

    /**
     * Notes that the app answers; a late answer of a stopped or earlier run changes nothing.
     */
    public function ready(DemoRunData $data): void
    {
        if (! $this->isStartingRun($data->runNumber)) {
            return;
        }

        $now = CarbonImmutable::now();

        $this->state = DemoState::Idle;
        $this->step = DemoStep::Waiting;
        $this->last_activity_at = $now;
        $this->deadline_at = $this->idleDeadline($now);

        $this->saveAndAnnounce();
    }

    /**
     * Keeps the run awake; a use shortly after the kept one writes nothing.
     */
    public function use(DemoRunData $data): void
    {
        if ($data->runNumber !== $this->run_number || ! $this->isAnswering()) {
            return;
        }

        $now = CarbonImmutable::now();

        if ($this->isUsedJustNow($now)) {
            return;
        }

        $wasIdle = $this->state->is(DemoState::Idle);

        $this->state = DemoState::Running;
        $this->last_activity_at = $now;
        $this->deadline_at = $this->withinMaximum($now->addSeconds(self::RUNNING_SECONDS));

        $wasIdle ? $this->saveAndAnnounce() : $this->save();
    }

    /**
     * Does what the passed deadline asks: ends the run, notes it idle, or puts off the next try of a removal.
     */
    public function settle(): void
    {
        $now = CarbonImmutable::now();

        if ($this->deadline_at === null || $this->deadline_at->gt($now)) {
            return;
        }

        if (! $this->isLive()) {
            $this->deadline_at = $this->hasLeftovers() ? $now->addSeconds(self::CLEANUP_RETRY_SECONDS) : null;

            $this->save();

            return;
        }

        if ($this->state->is(DemoState::Starting)) {
            $this->end(DemoState::Failed, failure: new Some(DemoFailure::NoAnswer));

            $this->raise($this->failed(DemoFailure::NoAnswer));

            return;
        }

        if ($this->maximumTime()->lte($now)) {
            $this->end(DemoState::Stopped, new Some(DemoStopReason::MaximumTime));

            return;
        }

        $quietAt = $this->idleDeadline($this->last_activity_at ?? $now);

        if ($quietAt->lte($now)) {
            $this->end(DemoState::Stopped, new Some(DemoStopReason::Quiet));

            return;
        }

        $this->state = DemoState::Idle;
        $this->deadline_at = $quietAt;

        $this->saveAndAnnounce();
    }

    /**
     * Stops the demo; a stop by hand also holds a demo that does not run.
     */
    public function stop(DemoStopReason $reason): void
    {
        throw_if($this->state->is(DemoState::Deleted), DemoRefused::wrongState());

        if (! $this->isLive() && ! $reason->is(DemoStopReason::ByHand)) {
            return;
        }

        $this->end(DemoState::Stopped, new Some($reason));
    }

    /**
     * Notes why the run could not go on.
     */
    public function fail(DemoFailureData $data): void
    {
        if ($data->runNumber !== $this->run_number || ! $this->isLive()) {
            return;
        }

        $this->failure_detail = $data->detail->getOrElse(null);

        $this->end(DemoState::Failed, failure: new Some($data->failure));

        $this->raise($this->failed($data->failure, $data->detail, $data->output));
    }

    /**
     * Notes that the containers of the run are gone.
     */
    public function forgetContainers(DemoRunData $data): void
    {
        if ($data->runNumber !== $this->run_number) {
            return;
        }

        $this->app_container_id = null;
        $this->relay_container_id = null;

        // The files of a deleted demo go before its containers are forgotten, so from now on it takes no room.
        if ($this->state->is(DemoState::Deleted)) {
            $this->source_bytes = 0;
        }

        if (! $this->isLive()) {
            $this->deadline_at = null;
        }

        $this->save();
    }

    /**
     * Deletes the demo; its names are never used again.
     */
    public function retire(): void
    {
        if ($this->state->is(DemoState::Deleted)) {
            return;
        }

        $this->end(DemoState::Deleted);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a run is starting, running or idle.
     */
    public function isLive(): bool
    {
        return $this->state->isLive();
    }

    /**
     * Whether the app answers requests.
     */
    public function isAnswering(): bool
    {
        return $this->state->isOneOf(DemoState::Running, DemoState::Idle);
    }

    /**
     * Whether containers of the run are still recorded.
     */
    public function hasContainers(): bool
    {
        return $this->app_container_id !== null || $this->relay_container_id !== null;
    }

    /**
     * Whether the newest run is still starting.
     */
    public function isStartingRun(int $run): bool
    {
        return $run === $this->run_number && $this->state->is(DemoState::Starting);
    }

    /**
     * Whether a demo of the project and commit is not deleted.
     */
    public static function isKept(string $projectId, string $commit): bool
    {
        return self::query()->forCommit($projectId, $commit)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The ids of the project's demos that start, run or are idle.
     *
     * @param  string  $projectId
     * @return list<string>
     */
    public static function liveIdsOfProject(string $projectId): array
    {
        return self::query()->live()->where('project_id', $projectId)->limit(self::ALL_OF_PROJECT)->pluck('id')->values()->all();
    }

    /**
     * The ids of the project's demos that are not deleted.
     *
     * @param  string  $projectId
     * @return list<string>
     */
    public static function keptIdsOfProject(string $projectId): array
    {
        return self::query()->where('project_id', $projectId)->where('state', '<>', DemoState::Deleted)
            ->limit(self::ALL_OF_PROJECT)->pluck('id')->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DemoResource
    {
        return DemoResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a new copy with which all demos take more than their share; no demo is deleted to make room.
     *
     * @param  Actor  $actor
     * @param  int  $sourceBytes
     * @param  DemoAccess  $access
     * @return void
     *
     * @throws DemoRefused naming the largest demos the actor may see
     */
    private static function assertFits(Actor $actor, int $sourceBytes, DemoAccess $access): void
    {
        $taken = (int) self::query()->occupying()->sum('source_bytes')
            + self::query()->occupying()->count() * self::LOG_BYTES;

        if ($taken + $sourceBytes + self::LOG_BYTES <= self::DISK_BYTES_LIMIT) {
            return;
        }

        $seen = self::query()->largest()->limit(self::LOOKED_AT_LIMIT)->get()
            ->filter(static fn (self $demo): bool => $access->maySee($actor, $demo))
            ->take(self::NAMED_LIMIT);

        throw DemoRefused::noSpace($seen->map->asResource()->values()->all());
    }

    // ----------[ Internals ]----------

    /**
     * Whether a running demo had its use written moments ago.
     */
    private function isUsedJustNow(CarbonImmutable $now): bool
    {
        return $this->state->is(DemoState::Running)
            && $this->last_activity_at?->gt($now->subSeconds(self::USE_WRITE_SECONDS));
    }

    /**
     * Whether the demo has these settings.
     */
    private function isMadeOf(MakeDemoData $data): bool
    {
        return $this->file === $data->file
            && $this->service === $data->service
            && $this->port === $data->port
            && $this->data->is($data->data);
    }

    /**
     * Whether the cause may start the demo from its state.
     */
    public function isStartableBy(DemoStartCause $cause): bool
    {
        if ($this->state->is(DemoState::Made)) {
            return true;
        }

        if ($cause->is(DemoStartCause::Manager)) {
            return $this->state->isOneOf(DemoState::Stopped, DemoState::Failed);
        }

        return $this->state->is(DemoState::Stopped)
            && in_array($this->stop_reason, [DemoStopReason::Quiet, DemoStopReason::LowMemory], true);
    }

    /**
     * Ends the run; recorded containers are removed at once.
     *
     * @param  DemoState  $state
     * @param  Option<DemoStopReason>  $reason
     * @param  Option<DemoFailure>  $failure
     * @return void
     */
    private function end(DemoState $state, Option $reason = new None(), Option $failure = new None()): void
    {
        $this->state = $state;
        $this->step = DemoStep::Waiting;
        $this->stop_reason = $reason->getOrElse(null);
        $this->failure = $failure->getOrElse(null);
        $this->deadline_at = $this->hasLeftovers() ? CarbonImmutable::now() : null;

        $this->saveAndAnnounce();
    }

    /**
     * The event of a failed run.
     *
     * @param  DemoFailure  $failure
     * @param  Option<string>  $detail
     * @param  Option<string>  $output
     * @return DemoRunFailed
     */
    private function failed(DemoFailure $failure, Option $detail = new None(), Option $output = new None()): DemoRunFailed
    {
        return new DemoRunFailed(
            $this->id,
            $this->actor_id,
            $this->name,
            $this->port,
            $failure,
            $detail,
            $output,
        );
    }

    /**
     * Whether an ended run still has containers, or a deleted demo still has files.
     */
    private function hasLeftovers(): bool
    {
        return $this->hasContainers() || ($this->state->is(DemoState::Deleted) && $this->source_bytes > 0);
    }

    /**
     * When the run ends whatever its use.
     */
    private function maximumTime(): CarbonImmutable
    {
        return ($this->started_at ?? CarbonImmutable::now())->addHours(self::MAXIMUM_RUN_HOURS);
    }

    /**
     * The time, or the end of the longest run when that comes first.
     */
    private function withinMaximum(CarbonImmutable $time): CarbonImmutable
    {
        return $time->min($this->maximumTime());
    }

    /**
     * When a run that was last used then stops for being quiet.
     */
    private function idleDeadline(CarbonImmutable $usedAt): CarbonImmutable
    {
        return $this->withinMaximum($usedAt->addMinutes(self::QUIET_MINUTES));
    }

    /**
     * Saves and says that the run changed.
     */
    private function saveAndAnnounce(): void
    {
        $this->save();

        $this->raise(new DemoRunChanged($this->id, $this->project_id, $this->run_number, $this->state, $this->step));
    }

    /**
     * A slug of the name no demo ever had.
     */
    private static function freeSlug(string $name): string
    {
        $slug = self::slugOf($name);

        if (! self::query()->where('slug', $slug)->exists()) {
            return $slug;
        }

        return "{$slug}-".Str::lower(Str::random(6));
    }

    /**
     * A host name of the name no demo ever had.
     */
    private static function freeHostName(string $name): string
    {
        return self::slugOf($name).'-'.Str::lower(Str::random(4));
    }

    /**
     * The name as letters, numbers and dashes.
     */
    private static function slugOf(string $name): string
    {
        return Str::of($name)->slug()->substr(0, 50)->trim('-')->whenEmpty(static fn () => Str::of('demo'))->toString();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the demos that start, run or are idle.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereIn('state', [DemoState::Starting, DemoState::Running, DemoState::Idle]);
    }

    /**
     * Keeps the demos whose files are still on the disk.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function occupying(Builder $query): void
    {
        $query->where(static fn (Builder $either): Builder => $either->where('state', '<>', DemoState::Deleted)
            ->orWhere('source_bytes', '>', 0));
    }

    /**
     * Keeps the demos that are not deleted, those with the largest copy first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function largest(Builder $query): void
    {
        $query->where('state', '<>', DemoState::Deleted)->orderByDesc('source_bytes')->orderBy('id');
    }

    /**
     * Keeps the demo of the project and commit that is not deleted.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     * @param  string  $commit
     */
    #[Scope]
    protected function forCommit(Builder $query, string $projectId, string $commit): void
    {
        $query->where('project_id', $projectId)->where('commit', $commit)->where('state', '<>', DemoState::Deleted);
    }

    /**
     * Keeps the demos whose deadline has passed, the longest passed first.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $now
     */
    #[Scope]
    protected function due(Builder $query, CarbonImmutable $now): void
    {
        $query->where('deadline_at', '<=', $now)->orderBy('deadline_at');
    }

    /**
     * Keeps the demo with the slug that is not deleted.
     *
     * @param  Builder<self>  $query
     * @param  string  $slug
     */
    #[Scope]
    protected function withSlug(Builder $query, string $slug): void
    {
        $query->where('state', '<>', DemoState::Deleted)->where('slug', $slug);
    }

    /**
     * Keeps the demo with the host name that is not deleted.
     *
     * @param  Builder<self>  $query
     * @param  string  $hostName
     */
    #[Scope]
    protected function onHost(Builder $query, string $hostName): void
    {
        $query->where('state', '<>', DemoState::Deleted)->where('host_name', $hostName);
    }
}
