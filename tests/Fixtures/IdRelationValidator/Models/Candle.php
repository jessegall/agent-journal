<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdRelationValidator\Models;

use App\Engine\Records\Concerns\TransfersToActor;
use Illuminate\Database\Eloquent\Model;

/**
 * A candle that belongs to an actor through the trait that hands it to another one.
 *
 * @property string $id
 * @property string $actor_id
 */
final class Candle extends Model
{
    use TransfersToActor;
}
