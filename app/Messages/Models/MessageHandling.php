<?php

declare(strict_types=1);

namespace App\Messages\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Events\MessageClaimed;
use App\Messages\Events\MessageHandlingDelivered;
use App\Messages\Events\MessageHandlingGranted;
use App\Messages\Resources\MessageHandlingResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One reader's grant of a message's work: exclusive for a claim, beside other readers otherwise. It records a decision
 * already made, never a handling setting of a message or an inbox.
 *
 * @property string $id
 * @property string $message_id
 * @property string $reader_type
 * @property string $reader_id
 * @property bool $exclusive
 * @property CarbonImmutable $granted_at
 * @property CarbonImmutable|null $delivered_at
 *
 * @mixin \Eloquent
 */
#[Table('message_handlings')]
final class MessageHandling extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const string CREATED_AT = 'granted_at';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exclusive' => 'boolean',
            'granted_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Grants the reader the message's work and raises one fact for it: MessageClaimed for an exclusive grant,
     * MessageHandlingGranted otherwise.
     */
    public static function create(
        Message $message,
        ActorReference $reader,
        bool $isExclusive,
        CarbonImmutable $at,
    ): void {
        $grant = new self();
        $grant->message_id = $message->id;
        $grant->reader_type = $reader->type;
        $grant->reader_id = $reader->id;
        $grant->exclusive = $isExclusive;
        $grant->granted_at = $at;
        $grant->saveAndAssert();

        if ($isExclusive) {
            $grant->raise(new MessageClaimed($message->id, $message->inbox_id, $reader));

            return;
        }

        $grant->raise(new MessageHandlingGranted($message->id, $message->inbox_id, $reader));
    }

    // ----------[ Mutations ]----------

    /**
     * The grant's work reached the reader: its answering state is on the reader's stack, once.
     */
    public function markDelivered(CarbonImmutable $at): void
    {
        $this->delivered_at = $at;
        $this->saveAndAssert();
        $this->raise(new MessageHandlingDelivered($this->message_id, $this->reader_id));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): MessageHandlingResource
    {
        return MessageHandlingResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The reader's grant of the message; none before one was made.
     */
    public static function findOfReader(string $messageId, ActorReference $reader): self|null
    {
        return self::query()->ofMessage($messageId)->ofReader($reader)->first();
    }

    /**
     * The reader's grant of the message, locked for update until the transaction ends; none before one was made.
     */
    public static function findLockedOfReader(string $messageId, ActorReference $reader): self|null
    {
        return self::query()->ofMessage($messageId)->ofReader($reader)->lockForUpdate()->first();
    }

    /**
     * Whether any reader holds a grant of the message.
     */
    public static function isGranted(string $messageId): bool
    {
        return self::query()->ofMessage($messageId)->exists();
    }

    /**
     * Whether some reader holds the message's exclusive claim.
     */
    public static function isClaimed(string $messageId): bool
    {
        return self::query()->ofMessage($messageId)->exclusive()->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofMessage(Builder $query, string $messageId): void
    {
        $query->where('message_id', $messageId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofReader(Builder $query, ActorReference $reader): void
    {
        $query->where('reader_type', $reader->type)->where('reader_id', $reader->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function messageIds(Builder $query): void
    {
        $query->select('message_id');
    }

    /**
     * The exclusive claims.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function exclusive(Builder $query): void
    {
        $query->where('exclusive', true);
    }
}
