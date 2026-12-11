<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Core\Inboxes\Resources\MessageReaderResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An actor who has read a message.
 *
 * @property string $id
 * @property string $message_id
 * @property string $actor_id
 * @property Carbon $created_at
 * @property-read Message $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('message_readers')]
final class MessageReader extends ChildModel
{
    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * Made only by its message.
     */
    public static function create(Message $message, Actor $actor): self
    {
        $reader = new self();
        $reader->message_id = $message->id;
        $reader->actor_id = $actor->getKey();
        $reader->save();

        return $reader;
    }

    // ----------[ Getters ]----------

    public function asResource(): MessageReaderResource
    {
        return MessageReaderResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Message, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the reads of the actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->getKey());
    }
}
