<?php

declare(strict_types=1);

namespace Tests\Fixtures\LocalArgumentNames;

final readonly class ShelfMaker
{
    public function make(string $title): ShelfLabel
    {
        $read = strtoupper($title);
        $width = strlen($title);

        return new ShelfLabel($read, $width);
    }
}
