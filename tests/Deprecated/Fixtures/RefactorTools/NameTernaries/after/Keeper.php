<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameTernaries;

/**
 * A class whose flagged ternaries the tool cannot name.
 */
final class Keeper
{
    public function fallback(string $name): string
    {
        $label = $name ?: 'none';

        return $label;
    }

    public function direct(string $name, bool $isLoud): string
    {
        return $isLoud ? 'HI' : $name;
    }
}
