<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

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
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forCause(string $causeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> uncertain()
 *
 * @mixin \Eloquent
 */
#[Table('turn_deliveries')]
final class TurnDelivery extends RootModel
{
    use BelongsToOneActor;

    /**
     * @var array<string, int>
     */
    protected $attributes = [
        'version' => 1,
    ];

    /**
     * @column status \Domain\Core\Agents\Enums\TurnDeliveryStatus
     * @column message_ids list<string>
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
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The delivery of the batch after what the turn observed: made at its first observation, moved on at each later one,
     * and refused when it would go back.
     *
     * @param  Option<self>  $prior  the delivery of the batch so far, locked
     * @param  Actor  $actor
     * @param  string  $inboxId
     * @param  DeliveryObservation  $observation
     * @return self
     *
     * @throws AgentRefused
     */
    public static function record(Option $prior, Actor $actor, string $inboxId, DeliveryObservation $observation): self
    {
        foreach ($prior as $delivery) {
            $delivery->moveTo($observation);

            return $delivery;
        }

        $delivery = new self();

        $delivery->actor_id = $actor->getKey();
        $delivery->inbox_id = $inboxId;
        $delivery->cause_key = $observation->causeKey;
        $delivery->message_ids = $observation->messageIds;
        $delivery->status = $observation->status;

        $delivery->save();

        return $delivery;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the delivery on to the observed status, one version up; refused when it would go back.
     *
     * @throws AgentRefused
     */
    public function moveTo(DeliveryObservation $observation): void
    {
        $this->assertForward($observation);

        $this->status = $observation->status;
        $this->version++;

        $this->save();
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
     * Refuses a status before the one the delivery has.
     *
     * @throws AgentRefused
     */
    private function assertForward(DeliveryObservation $observation): void
    {
        if ($observation->status->step() < $this->status->step()) {
            throw AgentRefused::deliveryBackward();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the deliveries to the one of the batch.
     *
     * @param  Builder<self>  $query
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
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Limits the deliveries to those a turn left being handed over, which cannot say whether the program got them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function uncertain(Builder $query): void
    {
        $query->where('status', TurnDeliveryStatus::Sending);
    }
}
