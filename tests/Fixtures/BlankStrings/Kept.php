<?php

declare(strict_types=1);

namespace Tests\Fixtures\BlankStrings;

/**
 * Texts with something in them; a blank string '' in a comment is no literal.
 */
final class Kept
{
    /**
     * A space, a zero, a new line, a word and two quotes: none of them is blank.
     *
     * @return list<string>
     */
    public function texts(): array
    {
        return [
            ' ',
            '0',
            "\n",
            'none',
            "''",
        ];
    }
}
