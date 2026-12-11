<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedPrefixNames;

final class NoteLabeler
{
    /**
     * @param  string  $noteTitle  the title to show
     */
    public function label(string $noteTitle): string
    {
        return strtoupper($noteTitle);
    }
}
