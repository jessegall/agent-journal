<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedParameterCallers;

/**
 * A row of a shelf: it hands a parameter on by its name, and leaves one unread that a trait or the framework asks for.
 */
final class ShelfRow
{
    use NamesRow;

    /**
     * @return array<string, string>
     */
    public function valuesOf(string $shelf): array
    {
        return compact('shelf');
    }

    public function terminate(object $request): void
    {
        self::labelOf('', 0);
    }

    private static function labelOf(string $shelf, int $row): string
    {
        return $shelf;
    }

    public function plainOf(string $shelf): string
    {
        return '';
    }
}
