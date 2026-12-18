<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\Pages\Contracts\ListedRecord;
use Illuminate\Database\Eloquent\Model;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\CabinetEvent;

/**
 * A cabinet of lamps, whose reload signals are worked out when asked: left for a hand fix.
 */
final class LampCabinet extends Model implements ListedRecord
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return array_merge(Lamp::invalidatedBy(), [CabinetEvent::class]);
    }
}
