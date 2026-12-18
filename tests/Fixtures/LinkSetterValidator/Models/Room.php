<?php

declare(strict_types=1);

namespace Tests\Fixtures\LinkSetterValidator\Models;

use App\Engine\Domains\RootModel;
use Spatie\LaravelData\Resource;

/**
 * A room a lamp stands in.
 *
 * @property string $id
 */
final class Room extends RootModel
{
    public function asResource(): Resource
    {
        return RoomResource::from($this);
    }
}
