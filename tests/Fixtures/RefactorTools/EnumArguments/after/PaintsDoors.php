<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumArguments;

use Tests\Fixtures\RefactorTools\EnumArguments\Paint\DoorColour;

/**
 * Paints a door in one of the colours.
 */
trait PaintsDoors
{
    protected function paint(string $door, DoorColour $colour, bool $isDry = false): string
    {
        return $isDry ? $door : $door.$colour->value;
    }
}
