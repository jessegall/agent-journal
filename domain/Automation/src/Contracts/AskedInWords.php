<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Options\Option;

/**
 * An action somebody can ask for in a sentence, such as "notify me".
 */
interface AskedInWords
{
    /**
     * What the action gets from the words that ask for it, by the names of its fields; none for words that ask for
     * something else.
     *
     * @param  string  $words
     * @return Option<array<string, string>>
     */
    public function inputFrom(string $words): Option;
}
