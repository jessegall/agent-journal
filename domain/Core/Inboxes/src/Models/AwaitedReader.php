<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\ChildModel;
use Domain\Core\Inboxes\Models\Concerns\Api\AwaitedReaderRelationApi;
use Domain\Core\Inboxes\Resources\AwaitedReaderResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A member of an inbox who still has to read a message somebody else wrote there since the member joined.
 *
 * @property string $id
 * @property string $message_id
 * @property string $inbox_id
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
#[Table('awaited_readers')]
final class AwaitedReader extends ChildModel
{
    use AwaitedReaderRelationApi;
    use BelongsToOneActor;

    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * Notes that each of the actors still has to read the message; one that stands there already stays.
     *
     * @param  Message  $message
     * @param  list<string>  $actorIds
     */
    public static function createFor(Message $message, array $actorIds): void
    {
        $awaited = array_map(static fn (string $actorId): array => [
            'message_id' => $message->id,
            'inbox_id' => $message->inbox_id,
            'actor_id' => $actorId,
        ], $actorIds);

        new self()->newQuery()->fillAndInsertOrIgnore($awaited);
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
    public function asResource(): AwaitedReaderResource
    {
        return AwaitedReaderResource::from($this);
    }
}
