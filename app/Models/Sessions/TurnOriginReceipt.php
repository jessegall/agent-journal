<?php

declare(strict_types=1);

namespace App\Models\Sessions;

use App\Concerns\BoundedReads;
use App\Concerns\InsertsAbsentRows;
use App\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;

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
    use InsertsAbsentRows;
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
}
