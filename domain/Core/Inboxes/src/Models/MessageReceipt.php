<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageReceiptRelationApi;
use Domain\Core\Inboxes\Resources\MessageReceiptResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * What one member did with a message: when it first read it, the turn it was last shown in, and when it was answered.
 *
 * @property string $id
 * @property string $message_id
 * @property string $actor_id
 * @property Carbon $first_read_at
 * @property \App\Engine\Options\ClearableOption<string> $settled_at
 * @property \App\Engine\Options\ClearableOption<string> $reply_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Domain\Core\Inboxes\Models\Message|null $reply
 * @property-read \Domain\Core\Inboxes\Models\Message $root
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @mixin \Eloquent
 */
#[Table('message_receipts')]
final class MessageReceipt extends ChildModel
{
    use BelongsToOneActor;
    use MessageReceiptRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'first_read_at' => 'datetime',
            'settled_at' => ClearableOption::class,
            'reply_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its message, when the actor first reads it.
     */
    public static function create(Message $message, Actor $actor): self
    {
        $receipt = new self();

        $receipt->setActor($actor);

        $receipt->setMessage($message);

        $receipt->first_read_at = Date::now();

        $receipt->save();

        return $receipt;
    }

    // ----------[ Mutations ]----------

    /**
     * Records that the reply answered the message; the first answer stays.
     */
    public function replyWith(Message $reply): void
    {
        if ($this->isSettled()) {
            return;
        }

        $this->setReply($reply);

        $this->settled_at = Date::now();

        $this->save();
    }

    /**
     * Records that the actor acknowledged the message without a written answer; the first answer stays.
     */
    public function acknowledge(): void
    {
        if ($this->isSettled()) {
            return;
        }

        $this->settled_at = Date::now();

        $this->save();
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

    /**
     * The message that answered this one; none for a message only acknowledged.
     *
     * @return BelongsTo<Message, $this>
     */
    public function reply(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor answered or acknowledged the message.
     */
    public function isSettled(): bool
    {
        return $this->settled_at->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MessageReceiptResource
    {
        return MessageReceiptResource::from($this);
    }
}
