<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LocalArgumentRenames;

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
}
