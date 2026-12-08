<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Resources\TurnOriginReceiptResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One origin a turn answers, such as a message or a notice, kept once per turn: the exact batch the turn was decided
 * for.
 *
 * @property string $id
 * @property string $turn_id
 * @property string $origin_key
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read SessionTurn $turn
 *
 * @mixin \Eloquent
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
        $query->select('id')->where('turn_id', $turnId)->whereRaw(
            "origin_key = encode(sha256(convert_to(concat(?::text, messages.id, ?::text), 'UTF8')), 'hex')",
            [$prefix, $suffix],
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
