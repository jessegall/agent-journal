<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergedMethods;

/**
 * A printer that makes labels and stickers.
 */
final class Printer
{
    /**
     * The labels of the texts, and the sticker of the first.
     *
     * @param  list<string>  $texts
     * @return list<Label|Sticker>
     */
    public function print(array $texts): array
    {
        return [
            Label::of('first'),
            ...array_map(Label::of(...), $texts),
            Sticker::ofText($texts[0]),
        ];
    }
}
