<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\StateQuestions;

/**
 * The bulb in a lamp, with the colour it glows.
 */
final readonly class Bulb
{
    public function __construct(
        public string $colour,
    ) {}
}
