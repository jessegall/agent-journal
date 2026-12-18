<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageReactionRelationApi;
use Domain\Core\Inboxes\Resources\MessageReactionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A reaction an actor gave a message.
 *
 * @property string $id
 * @property string $message_id
 * @property string $actor_id
 * @property Reaction $reaction
 * @property Carbon $created_at
 * @property-read Message $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorAndReaction(\App\Engine\Actors\Contracts\Actor $actor, \Domain\Core\Inboxes\Enums\Reaction $reaction)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forMessages(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('message_reactions')]
final class MessageReaction extends ChildModel
{
    use BelongsToOneActor;
    use MessageReactionRelationApi;

    /**
     * The updated at.
     */
    public const string|null UPDATED_AT = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'reaction' => Reaction::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its message.
     */
    public static function create(Message $message, Actor $actor, MessageReactionData $data): self
    {
        $given = new self();

        $given->setActor($actor);

        $given->fillFromData($data);

        $given->setMessage($message);

        $given->save();

        return $given;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Message, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MessageReactionResource
    {
        return MessageReactionResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to those of these messages.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function forMessages(Builder $query, array $messageIds): void
    {
        $query->whereIn($this->qualifyColumn('message_id'), $messageIds);
    }

    /**
     * Limits the query to the actor's reactions of the kind.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  Reaction  $reaction
     */
    #[Scope]
    protected function forActorAndReaction(Builder $query, Actor $actor, Reaction $reaction): void
    {
        $query->where('actor_id', $actor->getKey())->where('reaction', $reaction->value);
    }
}
