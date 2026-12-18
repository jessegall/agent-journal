<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LocalArgumentRenames;

use App\Engine\Options\Option;
use App\Engine\Options\Some;

final readonly class ShelfMaker
{
    public function make(string $title): ShelfLabel
    {
        $text = strtoupper($title);
        $width = strlen($title);

        return new ShelfLabel($text, $width);
    }

    /**
     * @return list<ShelfLabel>
     */
    public function makeTwo(): array
    {
        $firstText = 'Fiction';
        $secondText = 'Poetry';

        return [
            new ShelfLabel($firstText, 1),
            new ShelfLabel($secondText, 2),
        ];
    }

    public function maybe(string $title): Option
    {
        $label = strtoupper($title);

        return new Some($label);
    }
}
