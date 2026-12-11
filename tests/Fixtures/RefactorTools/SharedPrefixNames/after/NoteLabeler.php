<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedPrefixNames;

final class NoteLabeler
{
    /**
     * @param  string  $title  the title to show
     */
    public function label(string $title): string
    {
        return strtoupper($title);
    }
}
