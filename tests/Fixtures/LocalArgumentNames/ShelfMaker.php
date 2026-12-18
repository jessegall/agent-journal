<?php

declare(strict_types=1);

namespace Tests\Fixtures\LocalArgumentNames;

use App\Engine\Options\Option;
use App\Engine\Options\Some;

final readonly class ShelfMaker
{
    public function make(string $title): ShelfLabel
    {
        $read = strtoupper($title);
        $width = strlen($title);

        return new ShelfLabel($read, $width);
    }

    public function maybe(string $title): Option
    {
        $label = strtoupper($title);

        return new Some($label);
    }
}
