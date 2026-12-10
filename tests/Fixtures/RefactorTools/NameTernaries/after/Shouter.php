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
        return $this->greeting($isLoud, $name);
    }
    private function greeting(bool $isLoud, string $name): string
    {
        if ($isLoud) {
            return 'HI';
        }
        return $name;
    }
}
