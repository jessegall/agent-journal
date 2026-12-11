<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataClasses\Data;

/**
 * A value in a Data folder that extends no Spatie class: the data classes test names it.
 */
final readonly class PlainLabel
{
    public function __construct(public string $text) {}
}
