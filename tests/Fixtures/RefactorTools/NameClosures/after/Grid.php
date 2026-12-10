<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NameClosures;

/**
 * A class whose closure holds another closure.
 */
final class Grid
{
    /**
     * @param  list<list<string>>  $rows
     * @return list<list<string>>
     */
    public function copy(array $rows): array
    {
        return array_map(self::copyRow(...), $rows);
    }
    private static function copyRow(array $row): array
    {
        return array_map(static fn (string $cell): string => $cell, $row);
    }
}
