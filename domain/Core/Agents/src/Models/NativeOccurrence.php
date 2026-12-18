<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Contracts;
use App\Engine\Domains\RootModel;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Actors\Models\Actor;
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
 * @property string $child_actor_id
 * @property string $host_actor_id
 * @property string $driver_run_id
 * @property string $session_digest
 * @property string $occurrence
 * @property int $sequence
 * @property NativeStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Actor $childActor
 * @property-read DriverRun $driverRun
 * @property-read Actor $hostActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forChild(Agent $child, string $occurrence)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> runningIn(string $runId)
 *
 * @mixin \Eloquent
 */
#[Table('native_occurrences')]
final class NativeOccurrence extends RootModel
{
    use NativeOccurrenceRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => NativeStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The first start of the child the host's run reported.
     */
    public static function create(
        Agent $child,
        Contracts\Actor $childActor,
        Contracts\Actor $hostActor,
        DriverRun $run,
        OccurrenceChange $data,
    ): self {
        $entry = new self();

        $entry->setChildActor($childActor);
        $entry->setHostActor($hostActor);
        $entry->setDriverRun($run);

        $entry->fillFromData($data);

        $entry->save();

        $entry->raise(self::changeOf($child, $entry));

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes a later report of the child: a stop from the run it started in, or a new start in the same session after
     * it ended. A repeated, older or unproved report changes nothing.
     */
    public function recordReport(Agent $child, DriverRun $run, OccurrenceChange $change): void
    {
        if (! $this->isAccepted($run, $change)) {
            return;
        }

        $this->fillFromData($change);
        $this->setDriverRun($run);
        $this->save();

        $this->raise(self::changeOf($child, $this));
    }

    /**
     * Marks the child interrupted, as the run it was running in ended before it reported a stop.
     */
    public function interrupt(Agent $child): void
    {
        $this->status = NativeStatus::Interrupted;

        $this->save();

        $this->raise(self::changeOf($child, $this));
    }

    // ----------[ Relations ]----------

    /**
     * The child actor of the native occurrence.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function childActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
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
     * Whether it is newer.
     */
    private function isNewer(OccurrenceChange $change, bool $isSameRun): bool
    {
        return ! $isSameRun || $change->sequence > $this->sequence;
    }

    /**
     * The event that says where the child of this entry stands now.
     */
    private static function changeOf(Agent $child, self $entry): NativeOccurrenceChanged
    {
        return new NativeOccurrenceChanged(
            $child->id,
            $child->actor_id,
            $child->number,
            $entry->host_actor_id,
            $entry->driver_run_id,
            $entry->occurrence,
            $entry->status,
        );
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the entry of the child's run with the identity.
     *
     * @param  Builder<self>  $query
     * @param  Agent  $child
     * @param  string  $occurrence
     */
    #[Scope]
    protected function forChild(Builder $query, Agent $child, string $occurrence): void
    {
        $query->where('child_actor_id', $child->actor_id)->where('occurrence', $occurrence);
    }

    /**
     * Limits the query to the children still running in the host's run.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function runningIn(Builder $query, string $runId): void
    {
        $query->where('driver_run_id', $runId)->where('status', NativeStatus::Running);
    }
}
