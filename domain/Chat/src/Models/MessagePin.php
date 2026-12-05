<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Chat\Resources\MessagePinResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $inbox_id
 * @property string $message_id
 * @property CarbonImmutable $pinned_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class MessagePin extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;

    public const int DEFAULT_LIMIT = 50;

    public const int LARGEST_LIMIT = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['pinned_at' => 'immutable_datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Pins the message in the conversation for the owner; pinning it again keeps the one pin.
     */
    public static function create(
        ActorReference $owner,
        string $inboxId,
        string $messageId,
    ): self {
        $existing = self::findOwnedOfMessage($owner, $inboxId, $messageId);

        if ($existing !== null) {
            return $existing;
        }

        $pin = new self();
        $pin->setMessage($owner, $inboxId, $messageId);
        $pin->save();

        return $pin;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): MessagePinResource
    {
        return MessagePinResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setMessage(ActorReference $owner, string $inboxId, string $messageId): void
    {
        $this->inbox_id = $inboxId;
        $this->message_id = $messageId;
        $this->pinned_at = CarbonImmutable::now();

        $this->belongTo($owner);
    }

    // ----------[ Queries ]----------

    /**
     * The owner's pin of the message; none before it.
     */
    public static function findOwnedOfMessage(ActorReference $owner, string $inboxId, string $messageId): self|null
    {
        return self::query()->ownedBy($owner)->ofMessage($inboxId, $messageId)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * The pins of the inbox's message.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofMessage(Builder $query, string $inboxId, string $messageId): void
    {
        $query->where('inbox_id', $inboxId)->where('message_id', $messageId);
    }

    /**
     * The rows by pinned at descending, then id descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestPinnedFirst(Builder $query): void
    {
        $query->orderByDesc('pinned_at');
        $query->orderByDesc('id');
    }
}
