<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadClasses;

/**
 * A reader of words in a text, which reads no records: no resolver is asked of it.
 */
final class WordReader
{
    /**
     * @return list<string>
     */
    public function words(string $text): array
    {
        return explode(' ', $text);
    }
}
