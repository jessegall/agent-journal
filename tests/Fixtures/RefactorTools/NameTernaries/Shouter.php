<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameTernaries;

/**
 * A class whose ternary has no name of its own.
 */
final class Shouter
{
    public function shout(string $name, bool $isLoud): string
    {
        return $isLoud ? 'HI' : $name;
    }
}
