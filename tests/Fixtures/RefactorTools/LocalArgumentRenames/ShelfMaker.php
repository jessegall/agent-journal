<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LocalArgumentRenames;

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

    /**
     * @return list<ShelfLabel>
     */
    public function makeTwo(): array
    {
        $first = 'Fiction';
        $second = 'Poetry';

        return [
            new ShelfLabel($first, 1),
            new ShelfLabel($second, 2),
        ];
    }

    public function maybe(string $title): Option
    {
        $label = strtoupper($title);

        return new Some($label);
    }
}
