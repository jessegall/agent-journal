<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Resources\TurnOriginReceiptResource;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One origin a turn answers, such as a message or a notice, kept once per turn: the exact batch the turn was decided
 * for.
 *
 * @property string $id
 * @property string $turn_id
 * @property string $origin_key
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('turn_origin_receipts')]
final class TurnOriginReceipt extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRecords;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Records that the turn answers the origin; recording it again changes nothing.
     */
    public static function create(SessionTurn $turn, string $originKey): void
    {
        $receipt = new self();
        $receipt->turn_id = $turn->id;
        $receipt->origin_key = $originKey;
        $receipt->insertIfAbsent();
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TurnOriginReceiptResource
    {
        return TurnOriginReceiptResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * @param  list<string>  $keys
     * @return list<string>
     */
    public static function resolveMatchingKeys(SessionTurn $turn, array $keys): array
    {
        $found = self::query()->forOrigins($turn, $keys)->limit(count($keys))->pluck('origin_key')->all();

        $origins = array_map(strval(...), $found);

        return array_values($origins);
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
}
