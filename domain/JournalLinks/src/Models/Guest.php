<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Concerns\ActsAsActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainModel;
use Domain\JournalLinks\Resources\GuestResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Someone who joined one chat by a guest link: an actor of its own, and never a user or an agent.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Engine\Actors\Models\Actor $actor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('journal_guests')]
final class Guest extends DomainModel implements Actor
{
    use ActsAsActor;

    // ----------[ Constructors ]----------

    /**
     * The guest of the chat under the name, with an actor of its own.
     */
    public static function create(string $inboxId, string $name): self
    {
        $guest = new self();

        $guest->inbox_id = $inboxId;
        $guest->name = $name;

        $guest->save();

        return $guest;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): GuestResource
    {
        return GuestResource::from(['id' => $this->id]);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the guests who are one of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }
}
