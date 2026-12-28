<?php

declare(strict_types=1);

namespace App\Engine\Presence\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Presence\Data\SignActorPresenceData;
use App\Engine\Presence\Events\ActorPresenceSigned;
use App\Engine\Presence\Events\ActorPresenceUpdated;
use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Presence\Resources\ActorPresenceResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * When an actor last gave a sign, such as a page request or a hook call, and whether it counts as online.
 *
 * @property string $id
 * @property string $actor_id
 * @property CarbonImmutable $last_sign_at
 * @property bool $is_online
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> exceptActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> online()
 * @method static \App\Engine\Domains\ModelQuery<static> onlineActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> onlineWithoutSignSince(\Illuminate\Support\Carbon $since)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('actor_presences')]
final class ActorPresence extends RootModel
{
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_online' => true];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'last_sign_at' => 'immutable_datetime',
            'is_online' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the presence of an actor that gives its first sign now, online.
     */
    public static function create(Actor $actor): self
    {
        $presence = new self();

        $presence->setActor($actor);

        $presence->last_sign_at = CarbonImmutable::now();

        $presence->save();

        $presence->raise(new ActorPresenceUpdated($presence->actor_id, true));

        return $presence;
    }

    // ----------[ Mutations ]----------

    /**
     * Records a later sign at the time given, and brings the actor online when it was not.
     */
    public function sign(SignActorPresenceData $data): void
    {
        $wasOnline = $this->is_online;

        $this->last_sign_at = $data->at->toImmutable();
        $this->is_online = true;

        $this->save();

        if (! $wasOnline) {
            $this->raise(new ActorPresenceSigned($this->actor_id, true));
        }
    }

    /**
     * Takes the actor offline.
     */
    public function markOffline(): void
    {
        $this->is_online = false;

        $this->save();

        $this->raise(new ActorPresenceWentOffline($this->actor_id, false));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ActorPresenceResource
    {
        return ActorPresenceResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to who is online.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function online(Builder $query): void
    {
        $query->where('is_online', true);
    }

    /**
     * Limits the presences to those of the actors that are online.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function onlineActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds)->where('is_online', true);
    }

    /**
     * The presence of one actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Leaves out the actors in the list.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function exceptActors(Builder $query, array $actorIds): void
    {
        $query->whereNotIn('actor_id', $actorIds);
    }

    /**
     * The online actors whose last sign is older than the time given.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $since
     */
    #[Scope]
    protected function onlineWithoutSignSince(Builder $query, Carbon $since): void
    {
        $query->where('is_online', true)->where('last_sign_at', '<', $since);
    }
}
