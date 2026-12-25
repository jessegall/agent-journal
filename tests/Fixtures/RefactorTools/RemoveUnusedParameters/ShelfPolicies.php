<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveUnusedParameters\Policies;

use Tests\Fixtures\RefactorTools\RemoveUnusedParameters\NamesShelf;

final class ShelfPolicy
{
    use NamesShelf;

    public function read(object $actor, object $shelf): bool
    {
        return true;
    }

    private static function labelOf(string $shelf, int $row): string
    {
        return $shelf;
    }

    private static function valuesOf(string $shelf): array
    {
        return compact('shelf');
    }

    private static function plainOf(string $shelf, int $row): string
    {
        return $shelf;
    }

    public static function plain(): string
    {
        return self::plainOf('top', 1);
    }
}
