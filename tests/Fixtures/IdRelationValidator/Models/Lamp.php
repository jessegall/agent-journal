<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdRelationValidator\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A lamp of one actor, whose bulb is held by a relation of another name.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $bulb_id
 */
final class Lamp extends Model
{
    use BelongsToOneActor;

    /**
     * The bulb that gives the lamp its light.
     *
     * @return BelongsTo<Bulb, $this>
     */
    public function light(): BelongsTo
    {
        return $this->belongsTo(Bulb::class, 'bulb_id');
    }
}
