<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

/**
 * A drawer's label, cleaned of the marks a printer adds.
 */
final class Label
{
    public function plain(string $text): string
    {
        return str_replace('*', '', $text);
    }

    public function quiet(string $text): string
    {
        return str_ireplace('LOUD', '', $text);
    }

    public function spaced(string $text): string
    {
        return str_replace('_', ' ', $text);
    }

    public function counted(string $text, int $count): string
    {
        return str_replace('*', '', $text, $count);
    }
}
