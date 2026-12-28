<?php

declare(strict_types=1);

namespace App\Engine\Records\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Concerns\NamesRecords;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Records\RecordReference;
use App\Engine\Records\Resources\RecordTransferResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * That a record went from one actor to another, and who gave it. The first one of a record names who made it.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $record_type
 * @property string $record_id
 * @property string $giver_actor_id
 * @property string $receiver_actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> firstOf(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> namingGone(string $end, string $type, \Illuminate\Database\Eloquent\Model $named)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('record_transfers')]
final class RecordTransfer extends RootModel
{
    use BelongsToOneActor;
    use NamesRecords;

    // ----------[ Constructors ]----------

    /**
     * Keeps that the actor had the record go from the giver to the receiver.
     */
    public static function between(Actor $actor, RecordReference $record, string $giverId, string $receiverId): self
    {
        $transfer = new self();

        $transfer->setActor($actor);

        $transfer->record_type = $record->type;
        $transfer->record_id = $record->id;
        $transfer->giver_actor_id = $giverId;
        $transfer->receiver_actor_id = $receiverId;

        $transfer->save();

        $transfer->raise(new RecordTransferred($transfer->id, $record->toText(), $giverId, $receiverId));

        return $transfer;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function recordEnds(): array
    {
        return ['record'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RecordTransferResource
    {
        return RecordTransferResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the transfers to the first one of the record, which names who made it.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function firstOf(Builder $query, RecordReference $record): void
    {
        $query->where('record_type', $record->type)
            ->where('record_id', $record->id)
            ->oldest('id')
            ->limit(1);
    }
}
