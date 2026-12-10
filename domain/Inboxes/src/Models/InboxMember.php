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

/**
 * An actor in an inbox.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_key
 */
#[Table('inbox_members')]
final class InboxMember extends ChildModel
{
    public const string|null UPDATED_AT = null;

    /**
     * Made only by its inbox.
     */
    public static function create(Inbox $inbox, Actor $actor): self
    {
        $member = new self();
        $member->inbox_id = $inbox->id;
        $member->actor_key = $actor->getKey();
        $member->save();

        return $member;
    }

    public function asResource(): InboxMemberResource
    {
        return new InboxMemberResource($this->id, $this->inbox_id, $this->actor_key);
    }

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_key', $actor->getKey());
    }
}
