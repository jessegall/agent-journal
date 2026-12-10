<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Messages\Models\Message;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Resources\TurnOriginReceiptResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Sessions\Models\SessionTurn;

/**
 * One origin a turn answers, such as a message or a notice, kept once per turn: the exact batch the turn was decided
 * for.
 *
 * @property string $id
 * @property string $turn_id
 * @property string $origin_key
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $message_id
 * @property string|null $inbox_id
 * @property int|null $message_number
 * @property-read RecordMetadata $record_metadata
 * @property-read SessionTurn $turn
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('turn_origin_receipts')]
final class TurnOriginReceipt extends JournalModel
{
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Records that the turn answers the origin. The caller has asked that the turn has no receipt of it yet.
     */
    public static function create(SessionTurn $turn, string $originKey): void
    {
        $receipt = new self();
        $receipt->turn_id = $turn->id;
        $receipt->origin_key = $originKey;
        $receipt->saveAndAssert();
    }

    // ----------[ Mutations ]----------

    /**
     * The origin is this message: the turn answers it, in its inbox, under its number.
     */
    public function recordMessage(Message $message): void
    {
        $this->message_id = $message->id;
        $this->inbox_id = $message->inbox_id;
        $this->message_number = $message->number;
        $this->saveAndAssert();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TurnOriginReceiptResource
    {
        return TurnOriginReceiptResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function forOrigins(Builder $query, SessionTurn $turn, array $keys): void
    {
        $query->where('turn_id', $turn->id)->whereIn('origin_key', $keys);
    }

    /**
     * The receipts of a turn whose origin is the message of the outer query: its key is the hash of the prefix, the
     * message's id and the suffix.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function originOfOuterMessage(Builder $query, string $turnId, string $prefix, string $suffix): void
    {
        $query->select('id')->where('turn_id', $turnId)->whereSha256Of(
            'origin_key',
            $prefix,
            'messages.id',
            $suffix,
        );
    }

    /**
     * The turn the record belongs to.
     *
     * @return BelongsTo<SessionTurn, $this>
     */
    public function turn(): BelongsTo
    {
        return $this->belongsTo(SessionTurn::class, 'turn_id');
    }
}
