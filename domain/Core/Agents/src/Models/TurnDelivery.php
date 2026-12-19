<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Events\TurnDeliveryDeleted;
use Domain\Core\Agents\Events\TurnDeliveryMoved;
use Domain\Core\Agents\Events\TurnDeliveryReduced;
use Domain\Core\Agents\Events\TurnDeliveryResumed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Concerns\Api\TurnDeliveryRelationApi;
use Domain\Core\Agents\Models\Support\HeldMessageCondition;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The delivery of a batch of an agent's waiting messages to its program: waiting, being handed over, or taken. It never
 * goes back, so a batch left being handed over by a turn that ended is never handed over again by itself.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $inbox_id
 * @property string $cause_key
 * @property list<string> $message_ids
 * @property TurnDeliveryStatus $status
 * @property int $version
 * @property-read ClearableOption<string> $reason
 * @property-write string|Option<string> $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingAny(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forCause(string $causeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sending()
 * @method static \App\Engine\Domains\ModelQuery<static> unsettled()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('turn_deliveries')]
final class TurnDelivery extends RootModel
{
    use BelongsToOneActor;
    use TurnDeliveryRelationApi;

    /**
     * @var array<string, int>
     */
    protected $attributes = ['version' => 1];

    /**
     * @column status \Domain\Core\Agents\Enums\TurnDeliveryStatus
     * @column message_ids list<string>
     * @column reason \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => TurnDeliveryStatus::class,
            'message_ids' => 'array',
            'version' => 'integer',
            'reason' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The delivery of the batch after what the turn observed: made at its first observation, moved on at each later one,
     * and refused when it would go back.
     *
     * @param  Actor  $actor
     * @param  InboxResource  $inbox
     * @param  DeliveryObservation  $observation
     * @return self
     *
     * @throws AgentRefused
     */
    public static function record(
        Actor $actor,
        InboxResource $inbox,
        DeliveryObservation $observation,
    ): self {
        $previous = self::query()->forActor($actor)->forCause($observation->causeKey)->lockForUpdate()->option();

        foreach ($previous as $delivery) {
            $delivery->moveTo($observation);

            return $delivery;
        }

        $delivery = new self();

        $delivery->setActor($actor);

        $delivery->setInbox($inbox);

        $delivery->fillFromData($observation);

        $delivery->save();

        return $delivery;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the delivery on to the observed status with the messages the turn holds now, one version up; refused when it
     * would go back.
     *
     * @param  DeliveryObservation  $observation
     *
     * @throws AgentRefused
     */
    public function moveTo(DeliveryObservation $observation): void
    {
        $this->assertForward($observation);

        $this->status = $observation->status;
        $this->message_ids = $observation->messageIds;

        $this->version++;

        $this->save();

        $this->raise(new TurnDeliveryMoved($this->id, $this->actor_id, $this->inbox_id));
    }

    /**
     * Resumes the waiting delivery once: its version goes up, so a second press of the same Resume does nothing, and the
     * reply that hands its messages over is given back to be queued.
     *
     * @param  DeliveryVersionData  $data
     * @return ReplyToMessage
     *
     * @throws AgentRefused
     */
    public function resume(DeliveryVersionData $data): ReplyToMessage
    {
        $this->assertResumable($data);

        $this->version++;

        $this->save();

        $this->raise(new TurnDeliveryResumed($this->id, $this->actor_id, $this->inbox_id));

        return new ReplyToMessage($this->actor_id, $this->inbox_id, (string) array_last($this->message_ids));
    }

    /**
     * Keeps a waiting delivery to the messages a later turn did not take: it goes once that turn took them all, and holds
     * only the rest when it took some. A delivery that is not waiting keeps what it holds.
     */
    public function retainWaiting(DeliveryObservation $taken): void
    {
        if ($this->status->isNot(TurnDeliveryStatus::Waiting)) {
            return;
        }

        $left = $taken->idsLeftOf($this->message_ids);

        if ($left === []) {
            $this->delete();

            $this->raise(new TurnDeliveryDeleted($this->id, $this->actor_id, $this->inbox_id));

            return;
        }

        if ($left !== $this->message_ids) {
            $this->message_ids = $left;
            $this->version++;

            $this->save();

            $this->raise(new TurnDeliveryReduced($this->id, $this->actor_id, $this->inbox_id));
        }
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the turn delivery.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TurnDeliveryResource
    {
        return TurnDeliveryResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a status that cannot follow the one the delivery has.
     *
     * @param  DeliveryObservation  $observation
     *
     * @throws AgentRefused
     */
    private function assertForward(DeliveryObservation $observation): void
    {
        if (! $observation->status->canFollow($this->status)) {
            throw AgentRefused::deliveryBackward();
        }
    }

    /**
     * Refuses to resume a delivery that is not waiting, or whose version changed since it was shown.
     *
     * @param  DeliveryVersionData  $data
     *
     * @throws AgentRefused
     */
    private function assertResumable(DeliveryVersionData $data): void
    {
        if ($this->status->isNot(TurnDeliveryStatus::Waiting) || $this->version !== $data->version) {
            throw AgentRefused::deliveryChanged();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the deliveries to the one of the batch.
     *
     * @param  Builder<self>  $query
     * @param  string  $causeKey
     */
    #[Scope]
    protected function forCause(Builder $query, string $causeKey): void
    {
        $query->where('cause_key', $causeKey);
    }

    /**
     * Limits the deliveries to those in the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Limits the deliveries to those that wait for a turn.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', TurnDeliveryStatus::Waiting);
    }

    /**
     * Limits the deliveries to those that wait or that a turn left being handed over, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unsettled(Builder $query): void
    {
        $query->whereIn('status', [TurnDeliveryStatus::Waiting, TurnDeliveryStatus::Sending])->oldest();
    }

    /**
     * Limits the deliveries to those a turn left being handed over, which cannot say whether the program got them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sending(Builder $query): void
    {
        $query->where('status', TurnDeliveryStatus::Sending);
    }

    /**
     * Limits the deliveries to those that hold any of the messages.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function containingAny(Builder $query, array $messageIds): void
    {
        HeldMessageCondition::anyOf($query, $messageIds);
    }
}
