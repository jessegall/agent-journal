<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageReaderRelationApi;
use Domain\Core\Inboxes\Resources\MessageReaderResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor who has read a message.
 *
 * @property string $id
 * @property string $message_id
 * @property string $actor_id
 * @property Carbon $created_at
 * @property-read Message $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('message_readers')]
final class MessageReader extends ChildModel
{
    use BelongsToOneActor;
    use MessageReaderRelationApi;

    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * Made only by its message.
     */
    public static function create(Message $message, Actor $actor): self
    {
        $reader = new self();

        $reader->setActor($actor);

        $reader->setMessage($message);

        $reader->save();

        return $reader;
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
    public function asResource(): MessageReaderResource
    {
        return MessageReaderResource::from($this);
    }
}
