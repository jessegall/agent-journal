<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Events\TurnDeliveryDeleted;
use Domain\Core\Agents\Events\TurnDeliveryMoved;
use Domain\Core\Agents\Events\TurnDeliveryReduced;
use Domain\Core\Agents\Events\TurnDeliveryResumed;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Concerns\Api\TurnDeliveryRelationApi;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * The delivery of a batch of an agent's waiting messages to its driver: waiting, being handed over, or taken. It never
 * goes back, so a batch left being handed over by a turn that ended is never handed over again by itself.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $inbox_id
 * @property string $cause_key
 * @property list<string> $message_ids
 * @property TurnDeliveryStatus $status
 * @property int $version
 * @property ClearableOption<string> $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> accepted()
 * @method static \App\Engine\Domains\ModelQuery<static> changedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> containingAny(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forCause(string $causeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> forReason(string $reason)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestWaitingForActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> replaced()
 * @method static \App\Engine\Domains\ModelQuery<static> sending()
 * @method static \App\Engine\Domains\ModelQuery<static> unsettled()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('turn_deliveries')]
final class TurnDelivery extends RootModel implements Prunable
{
    use BelongsToOneActor;
    use TurnDeliveryRelationApi;

    /**
     * The key of the setting that holds how many deliveries of messages are kept.
     */
    public const string KEPT = 'agents.deliveries_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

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
     * The delivery of the batch after what the turn observed: made at its first observation, and changed at each later one.
     *
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @param  DeliveryObservation  $observation
     * @return self
     */
    public static function record(
        Actor $actor,
        InboxContract $inbox,
        DeliveryObservation $observation,
    ): self {
        $previous = self::query()->forActor($actor)->forCause($observation->causeKey)->option();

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
     * Gives the delivery the observed status, why it waits and the messages the turn holds now, one version up.
     */
    public function moveTo(DeliveryObservation $observation): void
    {
        $this->fillFromData($observation);

        $this->version++;

        $this->save();

        $this->raise(new TurnDeliveryMoved($this->id, $this->actor_id, $this->inbox_id));
    }

    /**
     * Resumes the waiting delivery once, with the start that failed for it: its version goes up, so a second press of the
     * same Resume does nothing, and the reply that hands its messages over is given back to be queued.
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

        $failedStart = AgentStart::query()
            ->forActorId($this->actor_id)
            ->inInbox($this->inbox_id)
            ->withStatus(AgentStartStatus::Failed)
            ->option();

        $failedStart->forAll(static fn (AgentStart $start) => $start->resume());

        return new ReplyToMessage(
            $this->actor_id,
            $this->inbox_id,
            (string) array_last($this->message_ids),
            isOwed: true,
        );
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
     * The deliveries a driver took, but the newest of each agent in each inbox: that one says the agent has read there.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->accepted()->replaced()->newestFirst();
    }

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
     * Limits the deliveries to those before the last one the driver took for the same agent in the same inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replaced(Builder $query): void
    {
        $query->whereExists(
            static fn (Query\Builder $later) => $later->from('turn_deliveries as later')
                ->whereColumn('later.actor_id', 'turn_deliveries.actor_id')
                ->whereColumn('later.inbox_id', 'turn_deliveries.inbox_id')
                ->where('later.status', TurnDeliveryStatus::Accepted)
                ->whereColumn('later.id', '>', 'turn_deliveries.id'),
        );
    }

    /**
     * Orders the deliveries newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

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
     * Limits the deliveries to those that wait for the reason.
     *
     * @param  Builder<self>  $query
     * @param  string  $reason
     */
    #[Scope]
    protected function forReason(Builder $query, string $reason): void
    {
        $query->waiting()->where('reason', $reason);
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
     * Keeps the newest waiting delivery of each of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function newestWaitingForActors(Builder $query, array $actorIds): void
    {
        $query->waiting()->whereIn('actor_id', $actorIds)->distinct('actor_id')->orderBy('actor_id')->latest('id');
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
     * Limits the deliveries to those a turn left being handed over, which cannot say whether the driver got them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sending(Builder $query): void
    {
        $query->where('status', TurnDeliveryStatus::Sending);
    }

    /**
     * Keeps the ones that changed at the time or after it.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function changedSince(Builder $query, CarbonInterface $time): void
    {
        $query->where('updated_at', '>=', $time);
    }

    /**
     * Limits the deliveries to those the driver took.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function accepted(Builder $query): void
    {
        $query->where('status', TurnDeliveryStatus::Accepted);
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
        $ids = implode(',', $messageIds);

        $query->whereRaw("message_ids ??| string_to_array(?, ',')", [$ids]);
    }
}
