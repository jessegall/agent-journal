<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Dto\TurnPresentation;
use Domain\Core\Inboxes\Models\Concerns\Api\MessageReceiptRelationApi;
use Domain\Core\Inboxes\Resources\MessageReceiptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 * @property-read ClearableOption<string> $last_run_id
 * @property-write string|Option<string> $last_run_id
 * @property-read ClearableOption<string> $last_turn_id
 * @property-write string|Option<string> $last_turn_id
 * @property-read ClearableOption<string> $settled_at
 * @property-write string|Option<string>|\DateTimeInterface $settled_at
 * @property-read ClearableOption<string> $reply_id
 * @property-write string|Option<string> $reply_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DriverRun|null $lastRun
 * @property-read Message|null $reply
 * @property-read Message $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unansweredShownIn(\Domain\Core\Inboxes\Dto\TurnPresentation $presentation)
 *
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
            'last_run_id' => ClearableOption::class,
            'last_turn_id' => ClearableOption::class,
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
     * Records the turn the message was shown in; an answered message keeps the turn that answered it.
     */
    public function present(DriverRun $run, TurnPresentation $presentation): void
    {
        if ($this->isSettled()) {
            return;
        }

        $this->setLastRun($run);

        $this->last_turn_id = $presentation->turnId;

        $this->save();
    }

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
     * The run the actor was last shown the message in.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    public function lastRun(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'last_run_id');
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

    // ----------[ Scopes ]----------

    /**
     * Limits the receipts to those last shown in the run's turn and not answered.
     *
     * @param  Builder<self>  $query
     * @param  TurnPresentation  $presentation
     */
    #[Scope]
    protected function unansweredShownIn(Builder $query, TurnPresentation $presentation): void
    {
        $query->lastShownIn($presentation)->whereNull('settled_at');
    }

    /**
     * Limits the receipts to those last shown in the run's turn.
     *
     * @param  Builder<self>  $query
     * @param  TurnPresentation  $presentation
     */
    #[Scope]
    protected function lastShownIn(Builder $query, TurnPresentation $presentation): void
    {
        $query->where('last_run_id', $presentation->origin->runId)->where('last_turn_id', $presentation->turnId);
    }
}
