<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

/**
 * Finds the tokens in a shell line whose value the segment wrapper puts in their place.
 */
interface LineTokenSource
{
    /**
     * The tokens in the text, each once, with the id of what it stands for.
     *
     * @param  string  $text
     * @return array<string, string>
     */
    public function tokensIn(string $text): array;
}
