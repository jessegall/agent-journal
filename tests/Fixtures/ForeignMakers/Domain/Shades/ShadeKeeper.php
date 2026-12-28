<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Shades;

use Tests\Fixtures\ForeignMakers\Domain\Lamps\Data\LightLampData;
use Tests\Fixtures\ForeignMakers\Domain\Lamps\Dto\UnderLamp;
use Tests\Fixtures\ForeignMakers\Domain\Lamps\LampNames;
use Tests\Fixtures\ForeignMakers\Domain\Lamps\LampsApi;
use Tests\Fixtures\ForeignMakers\Domain\Lamps\Models\Lamp;

/**
 * A class of the shades domain that makes the lamps domain's objects, and one that only receives and reads them.
 */
final readonly class ShadeKeeper
{
    public function __construct(private LampsApi $lamps) {}

    /**
     * Makes a lamp, its Data and lights it.
     */
    public function lightNew(): string
    {
        $lamp = Lamp::create('lamp-1');
        $data = LightLampData::from(3);
        $other = new Lamp('lamp-2');

        return $this->lamps->light($lamp->id, $data).$other->id;
    }

    /**
     * Reads the lamp it is handed and lights it through the API's plain values.
     */
    public function lightGiven(Lamp $lamp): string
    {
        return $this->lamps->lightAt(Lamp::idOf($lamp), 3);
    }

    /**
     * The reference of the lamp as text, through a static method of the lamps domain that makes no object.
     */
    public function referenceOf(string $lampId): string
    {
        return Lamp::ofText($lampId);
    }

    /**
     * The form in which the names of the lit lamps are read.
     */
    public function litNames(): LampNames
    {
        return LampNames::ofLit();
    }

    /**
     * Where an agent starts that mends a shade.
     */
    public function mendingPlace(): UnderLamp
    {
        return new UnderLamp();
    }
}
