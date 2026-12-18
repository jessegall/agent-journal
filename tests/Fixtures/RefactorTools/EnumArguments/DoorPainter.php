<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumArguments;

/**
 * Hands the colour as its stored value, by place and by name; the door of the same text and an unknown colour are left.
 */
final class DoorPainter
{
    use PaintsDoors;

    public function paintAll(): void
    {
        $this->paint('red', 'red');
        $this->paint('back', isDry: true, colour: 'blue');
        $this->paint('side', 'green');
    }
}
