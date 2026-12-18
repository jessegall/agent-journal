<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReloadSignals;

use App\Http\Pages\Contracts\ListedRecord;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Override;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\LampEvent;
use Tests\Fixtures\RefactorTools\ReloadSignals\Events\RoomEvent;
use App\Engine\Records\Attributes\ReloadSignal;

/**
 * A lamp, whose list is read again after its own events and those of its room.
 */
#[Table('lamps')]
#[ReloadSignal(LampEvent::class, RoomEvent::class)]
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

    // ----------[ Scopes ]----------

    /**
     * Keeps the lamps that are on.
     */
    public function scopeLit(): void
    {
        $this->where('lit', true);
    }
}
