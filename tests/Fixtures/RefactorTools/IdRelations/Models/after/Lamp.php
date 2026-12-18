<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdRelations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A lamp that holds an actor, a reading room and a spare shade without their relations, and a shade whose relation
 * name is taken.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $reading_room_id
 * @property string $shade_id
 * @property string $spare_shade_id
 */
final class Lamp extends Model
{
    use BelongsToOneActor;
    use HasLight;

    /**
     * The name of the lamp's shade.
     */
    public function shade(): string
    {
        return 'linen';
    }

    // ----------[ Relations ]----------

    /**
     * The reading room of the lamp.
     *
     * @return BelongsTo<Room, $this>
     */
    public function readingRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * The spare shade of the lamp.
     *
     * @return BelongsTo<Shade, $this>
     */
    public function spareShade(): BelongsTo
    {
        return $this->belongsTo(Shade::class);
    }
}
