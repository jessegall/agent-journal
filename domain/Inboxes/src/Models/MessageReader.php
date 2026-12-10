<?php

declare(strict_types=1);

namespace Domain\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Inboxes\Resources\MessageReaderResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An actor who has read a message.
 *
 * @property string $id
 * @property string $message_id
 * @property string $actor_key
 */
#[Table('message_readers')]
final class MessageReader extends ChildModel
{
    public const string|null UPDATED_AT = null;

    /**
     * Made only by its message.
     */
    public static function create(Message $message, Actor $actor): self
    {
        $reader = new self();
        $reader->message_id = $message->id;
        $reader->actor_key = $actor->getKey();
        $reader->save();

        return $reader;
    }

    public function asResource(): MessageReaderResource
    {
        return new MessageReaderResource($this->id, $this->message_id, $this->actor_key);
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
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
