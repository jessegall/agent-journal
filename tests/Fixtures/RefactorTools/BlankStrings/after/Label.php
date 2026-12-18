<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use Illuminate\Support\Str;
/**
 * A drawer's label, cleaned of the marks a printer adds.
 */
final class Label
{
    public function plain(string $text): string
    {
        return Str::remove('*', $text);
    }

    public function quiet(string $text): string
    {
        return Str::remove('LOUD', $text, false);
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
