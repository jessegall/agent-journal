<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

/**
 * The title of a part.
 */
final class LampTitle
{
    /**
     * The title a part gives itself.
     */
    public static function of(string $part, string $title): string
    {
        return "{$title} of {$part}";
    }
}
