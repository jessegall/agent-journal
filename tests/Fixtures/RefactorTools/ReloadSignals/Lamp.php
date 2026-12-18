<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\Pages\Contracts\ListedRecord;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\RoomEvent;

/**
 * A lamp, whose list is read again after its own events and those of its room.
 */
#[Table('lamps')]
final class Lamp extends Model implements ListedRecord
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): LampItemData
    {
        return LampItemData::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            LampEvent::class,
            RoomEvent::class,
        ];
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the lamps that are on.
     */
    public function scopeLit(): void
    {
        $this->where('lit', true);
    }
}
