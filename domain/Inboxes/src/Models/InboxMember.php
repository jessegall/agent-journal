<?php

declare(strict_types=1);

namespace Domain\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Inboxes\Resources\InboxMemberResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An actor in an inbox.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property Carbon $created_at
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('inbox_members')]
final class InboxMember extends ChildModel
{
    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * Made only by its inbox.
     */
    public static function create(Inbox $inbox, Actor $actor): self
    {
        $member = new self();
        $member->inbox_id = $inbox->id;
        $member->actor_id = $actor->getKey();
        $member->save();

        return $member;
    }

    // ----------[ Getters ]----------

    public function asResource(): InboxMemberResource
    {
        return InboxMemberResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the memberships of the actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->getKey());
    }
}
