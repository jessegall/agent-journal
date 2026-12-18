<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumArguments;

use Tests\Fixtures\RefactorTools\EnumArguments\Paint\DoorColour;
/**
 * Hands the colour as its stored value, by place and by name; the door of the same text and an unknown colour are left.
 */
final class DoorPainter
{
    use PaintsDoors;

    public function paintAll(): void
    {
        $this->paint('red', DoorColour::Red);
        $this->paint('back', isDry: true, colour: DoorColour::Blue);
        $this->paint('side', 'green');
    }
}
