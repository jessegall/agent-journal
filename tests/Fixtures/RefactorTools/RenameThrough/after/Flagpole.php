<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameThrough;

/**
 * Another class with a method of the name.
 */
final class Flagpole
{
    public function hoist(string $flag): string
    {
        return $flag;
    }
}
