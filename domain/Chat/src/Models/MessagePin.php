<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Messages\Models\Message;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Chat\Events\MessagePinRemoved;
use Domain\Chat\Models\Concerns\BelongsToChat;
use Domain\Chat\Resources\MessagePinResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $chat_id
 * @property string $message_id
 * @property CarbonImmutable $pinned_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Chat $chat
 * @property-read Message $message
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class MessagePin extends JournalModel implements RootModel
{
    use BelongsToChat;
    use BelongsToOneActor;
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
     * Pins the message in the conversation for the owner; the caller pins it only when the owner has not yet.
     */
    public static function create(
        ActorReference $owner,
        string $inboxId,
        string $messageId,
    ): self {
        $pin = new self();
        $pin->setMessage($owner, $inboxId, $messageId);
        $pin->save();

        return $pin;
    }

    // ----------[ Mutations ]----------

    /**
     * The owner no longer pins the message.
     */
    public function remove(): void
    {
        $this->deleteAndAssert();
        $this->raise(new MessagePinRemoved($this->id, $this->message_id));
    }

    // ----------[ Getters ]----------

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
        $this->assignToChat($inboxId);
        $this->message_id = $messageId;
        $this->pinned_at = CarbonImmutable::now();

        $this->belongTo($owner);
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
        $query->inChat($inboxId)->where('message_id', $messageId);
    }

    /**
     * The pins of the message, in whichever inbox it is.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofMessageId(Builder $query, string $messageId): void
    {
        $query->where('message_id', $messageId);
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

    /**
     * The message the record belongs to.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }
}
