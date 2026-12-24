<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

/**
 * Finds the tokens in a shell line whose value the segment wrapper puts in their place. A token such as [[kind:id]] names
 * its kind and its id; the wrapper asks for the value at /line-tokens/kind/id, with its run's bearer, and shows the words
 * of an answer that is forbidden.
 */
interface LineTokenSource
{
    /**
     * The tokens in the text, each once, with its name: its kind and its id, such as kind:id.
     *
     * @param  string  $text
     * @return array<string, string>
     */
    public function tokensIn(string $text): array;
}
