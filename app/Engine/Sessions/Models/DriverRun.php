<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunRelationApi;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Sessions\Resources\DriverRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One start of an actor's program, named by the token its hooks call with: the engine's own root.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $subject
 * @property string $token_hash
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_ended
 * @property string $driver
 * @property-read Collection<int, DriverRunFileChange> $fileChanges
 * @property-read int|null $file_changes_count
 * @property-read Collection<int, DriverRunHookCall> $hookCalls
 * @property-read int|null $hook_calls_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorWithSubjectPrefix(string $actorId, string $prefix)
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withSubject(string $prefix, string $id)
 * @method static \App\Engine\Domains\ModelQuery<static> withToken(string $token)
 *
 * @mixin \Eloquent
 */
#[Table('driver_runs')]
final class DriverRun extends RootModel
{
    use DriverRunRelationApi;

    protected $attributes = [
        'is_ended' => false,
    ];

    protected function casts(): array
    {
        return ['is_ended' => 'boolean'];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the driver run on the driver with the hash of its token.
     */
    public static function create(Actor $actor, string $subject, string $tokenHash, string $driver): self
    {
        $run = new self();
        $run->actor_id = $actor->getKey();
        $run->subject = $subject;
        $run->token_hash = $tokenHash;
        $run->driver = $driver;
        $run->save();

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the files the run's file watcher found changed.
     *
     * @param  list<FileChangeData>  $changes
     */
    public function recordFileChanges(array $changes): void
    {
        if ($changes === []) {
            return;
        }

        foreach ($changes as $change) {
            $this->createFileChange($change);
        }

        $this->raise(new FileChangesRecorded($this->id, $this->actor_id, $this->subject));
    }

    /**
     * Records one hook call of the run, after the ones it has, and raises the event for it.
     */
    public function listen(HookCall $call): void
    {
        $this->touch();

        $this->createHookCall($this->nextHookCallNumber(), $call);

        $this->raise(new HookCalled(
            $this->id,
            $this->actor_id,
            $this->subject,
            $call->event,
            $call->toolName,
            $call->shellCall,
            $call->toolSummary,
        ));
    }

    /**
     * Ends the run: its token stops working, and its hook calls stay for what the agent did to be read.
     */
    public function end(): void
    {
        $this->is_ended = true;
        $this->save();
        $this->raise(new DriverRunEnded($this->id, $this->actor_id, $this->subject));
    }

    /**
     * Asks the run's program to stop its turn; a run that has ended has no turn to stop.
     */
    public function requestStop(): void
    {
        $this->assertOpen();
        $this->raise(new DriverRunStopRequested($this->id, $this->actor_id, $this->subject));
    }

    // ----------[ Getters ]----------

    /**
     * The actor the run belongs to.
     */
    public function actor(): Actor
    {
        return new KeyedActor($this->actor_id);
    }

    /**
     * The files the run changed, the newest first, at most the limit.
     *
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesNewestFirst(int $limit): array
    {
        $changes = $this->fileChanges()->newestFirst()->limit($limit)->get();

        $resources = $changes->map->asResource();

        return $resources->values()->all();
    }

    /**
     * The hook calls recorded after the one with the given number, in their order.
     *
     * @return list<DriverRunHookCallResource>
     */
    public function hookCallsAfter(int $number): array
    {
        $calls = $this->hookCalls()->after($number)->get();

        $resources = $calls->map->asResource();

        return $resources->values()->all();
    }

    /**
     * The tools the run's program asked to use, the newest first, at most the given number.
     *
     * @return list<DriverRunHookCallResource>
     */
    public function toolRequests(int $limit): array
    {
        $calls = $this->hookCalls()->toolRequestsNewestFirst()->limit($limit)->get();

        $resources = $calls->map->asResource();

        return $resources->values()->all();
    }

    /**
     * The calls made as the run's tools finished, the newest first, at most the given number.
     *
     * @return list<DriverRunHookCallResource>
     */
    public function toolFinishes(int $limit): array
    {
        $calls = $this->hookCalls()->toolFinishesNewestFirst()->limit($limit)->get();

        $resources = $calls->map->asResource();

        return $resources->values()->all();
    }

    public function asResource(): DriverRunResource
    {
        return DriverRunResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The files the run changed, as its file watcher reported them.
     *
     * @return HasMany<DriverRunFileChange, $this>
     */
    public function fileChanges(): HasMany
    {
        return $this->hasMany(DriverRunFileChange::class, 'driver_run_id');
    }

    /**
     * The hook calls the run's program made.
     *
     * @return HasMany<DriverRunHookCall, $this>
     */
    public function hookCalls(): HasMany
    {
        return $this->hasMany(DriverRunHookCall::class, 'driver_run_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a run that has ended.
     */
    private function assertOpen(): void
    {
        if ($this->is_ended) {
            throw DriverRunRefused::ended($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The number the run's next hook call takes.
     */
    private function nextHookCallNumber(): int
    {
        return (int) $this->hookCalls()->max('number') + 1;
    }

    // ----------[ Queries ]----------

    /**
     * The hash a run's token is stored as.
     */
    public static function hashOf(string $token): string
    {
        return hash('sha256', $token);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the runs to those whose subject is the record the prefix and id name, such as inbox:<id>.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSubject(Builder $query, string $prefix, string $id): void
    {
        $query->where('subject', $prefix.$id);
    }

    /**
     * Limits the runs to those of the actor whose subject starts with the prefix.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActorWithSubjectPrefix(Builder $query, string $actorId, string $prefix): void
    {
        $query->where('actor_id', $actorId)->where('subject', 'like', "{$prefix}%");
    }

    /**
     * Limits the runs to those that have not ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('is_ended', false);
    }

    /**
     * Orders the runs the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Limits the runs to the one that holds the token, while it has not ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withToken(Builder $query, string $token): void
    {
        $query->where('token_hash', self::hashOf($token))->where('is_ended', false);
    }
}
