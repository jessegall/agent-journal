<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdRelations\Models;

use Illuminate\Database\Eloquent\Model;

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
    use HasLight;

    /**
     * The name of the lamp's shade.
     */
    public function shade(): string
    {
        return 'linen';
    }
}
