<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OmittedValues;

use App\Engine\Options\None;

/**
 * Builds lamps.
 */
final class LampShop
{
    /**
     * A lamp that names every value.
     */
    public static function named(): LampData
    {
        return LampData::from([
            'label' => 'hall',
            'shade' => null,
            'colours' => [],
            'isLit' => false,
            'isDimmed' => true,
            'room' => new None(),
            'isSafe' => false,
        ]);
    }

    /**
     * A lamp that leaves out what stands from its dimmer on.
     */
    public static function made(): LampData
    {
        return new LampData('desk', new None(), [], true);
    }

    /**
     * A lamp built value by value.
     */
    public static function built(): LampData
    {
        return LampData::builder()
            ->label('attic')
            ->colours([])
            ->isLit(true)
            ->build();
    }

    /**
     * The change that puts a lamp out, its one value written as it is what the change is about.
     */
    public static function darkened(): UpdateLampData
    {
        return UpdateLampData::from(['isLit' => false]);
    }
}
