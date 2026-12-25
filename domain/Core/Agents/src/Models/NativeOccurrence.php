<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Contracts;
use App\Engine\Actors\Models\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Dto\OccurrenceChange;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Core\Agents\Models\Concerns\Api\NativeOccurrenceRelationApi;
use Domain\Core\Agents\Resources\NativeOccurrenceResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One run of a native child in a run of its host: where it stands, and the order of the report that sent it.
 *
 * @property string $id
 * @property string $host_actor_id
 * @property string $driver_run_id
 * @property string $session_digest
 * @property string $occurrence
 * @property int $sequence
 * @property NativeStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $child_id
 * @property CarbonImmutable $started_at
 * @property-read DriverRun $driverRun
 * @property-read Actor $hostActor
 * @property-read Agent|null $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> running()
 * @method static \App\Engine\Domains\ModelQuery<static> runningIn(list<string> $runIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withIdentity(string $sessionDigest, string $occurrence)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutChild()
 *
 * @mixin \Eloquent
 */
#[Table('native_occurrences')]
final class NativeOccurrence extends ChildModel
{
    use NativeOccurrenceRelationApi;

    /**
     * When the native subagent started is internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['started_at'];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'child_id' => ClearableOption::class,
            'started_at' => 'immutable_datetime',
            'status' => NativeStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The first start of the child the host's run reported, made only by the child.
     */
    public static function create(
        Agent $child,
        Contracts\Actor $hostActor,
        DriverRun $run,
        OccurrenceChange $data,
    ): self {
        $entry = new self();

        $entry->setAgent($child);
        $entry->setHostActor($hostActor);
        $entry->setDriverRun($run);

        $entry->fillFromData($data);
        $entry->started_at = CarbonImmutable::now();

        $entry->save();

        $entry->raiseChange($child);

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * Applies a later stop or start and reports whether it was accepted.
     */
    public function recordReport(Agent $child, DriverRun $run, OccurrenceChange $change): bool
    {
        if (! $this->isAccepted($run, $change)) {
            return false;
        }

        $this->fillFromData($change);
        $this->setDriverRun($run);

        // A child that is called back takes up a new job.
        if ($this->isRunning()) {
            $this->started_at = CarbonImmutable::now();
        }

        $this->save();

        $this->raiseChange($child);

        return true;
    }

    /**
     * Marks the child interrupted, as the run it was running in ended before it reported a stop.
     */
    public function interrupt(Agent $child): void
    {
        $this->status = NativeStatus::Interrupted;

        $this->save();

        $this->raiseChange($child);
    }

    // ----------[ Relations ]----------

    /**
     * The native child; none once its agent was deleted.
     *
     * @return BelongsTo<Agent, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'child_id');
    }

    /**
     * The host actor of the native occurrence.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function hostActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    /**
     * The driver run of the native occurrence.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    public function driverRun(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the child is running now.
     */
    public function isRunning(): bool
    {
        return $this->status->is(NativeStatus::Running);
    }

    /**
     * Whether the child reported its stop.
     */
    public function isFinished(): bool
    {
        return $this->status->is(NativeStatus::Finished);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): NativeOccurrenceResource
    {
        return NativeOccurrenceResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Whether the report moves the child on: a stop of the same run after its start, or a proved new start after it
     * ended.
     */
    private function isAccepted(DriverRun $run, OccurrenceChange $change): bool
    {
        $isSameRun = $this->driver_run_id === $run->id;

        if (! $this->isNewer($change, $isSameRun)) {
            return false;
        }

        if ($change->status->is(NativeStatus::Finished)) {
            return $isSameRun && $this->status->isNot(NativeStatus::Finished);
        }

        return $this->status->isNot(NativeStatus::Running) && $this->session_digest === $change->sessionDigest;
    }

    /**
     * Whether the change comes after what is kept: from another run, or later in the same one.
     */
    private function isNewer(OccurrenceChange $change, bool $isSameRun): bool
    {
        return ! $isSameRun || $change->sequence > $this->sequence;
    }

    /**
     * Raises the event that says where the child of this entry stands now.
     */
    private function raiseChange(Agent $child): void
    {
        $this->raise(new NativeOccurrenceChanged(
            $child->id,
            $child->actor_id,
            $child->number,
            $this->host_actor_id,
            $this->driver_run_id,
            $this->occurrence,
            $this->status,
            $this->wasRecentlyCreated,
            $this->getDriverRun()->subject,
        ));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the children still running in one of the runs.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $runIds
     */
    #[Scope]
    protected function runningIn(Builder $query, array $runIds): void
    {
        $query->whereIn('driver_run_id', $runIds)->running();
    }

    /**
     * Limits the query to the children still running.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->where('status', NativeStatus::Running);
    }

    /**
     * Limits the query to the children whose agent was deleted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutChild(Builder $query): void
    {
        $query->whereNull('child_id');
    }

    /**
     * Limits the query to the child with this identity in the driver's session.
     *
     * @param  Builder<self>  $query
     * @param  string  $sessionDigest
     * @param  string  $occurrence
     */
    #[Scope]
    protected function withIdentity(Builder $query, string $sessionDigest, string $occurrence): void
    {
        $query->where('session_digest', $sessionDigest)->where('occurrence', $occurrence);
    }
}
