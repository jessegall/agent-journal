<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ConstructorOrders;

use App\Engine\Domains\RootModel;

/**
 * A lamp whose constructor sets up its record out of order; a set-up already in order, and one that reads what it set
 * before, are left.
 */
final class Lamp extends RootModel
{
    public static function create(Room $room, string $id, LampData $data): self
    {
        $lamp = new self();

        $lamp->brightness = strlen($data->name);
        $lamp->id = $id;
        $lamp->fillFromData($data);
        $lamp->setRoom($room);
        $lamp->colour = 'white';

        $lamp->save();

        return $lamp;
    }

    public static function createOrdered(Room $room, LampData $data): self
    {
        $lamp = new self();

        $lamp->setRoom($room);

        $lamp->fillFromData($data);

        $lamp->colour = 'white';

        $lamp->save();

        return $lamp;
    }

    public static function createFromOwn(LampData $data): self
    {
        $lamp = new self();

        $lamp->colour = 'white';
        $lamp->fillFromData($data);
        $lamp->label = $lamp->colour;

        $lamp->save();

        return $lamp;
    }

    public function asResource(): \Spatie\LaravelData\Resource
    {
        return LampResource::from($this);
    }
}
