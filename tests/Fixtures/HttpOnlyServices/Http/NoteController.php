<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Notes\Contracts\ListedTitles;
use App\Notes\Support\NoteCounter;
use App\Notes\Support\NoteTitles;

/**
 * A controller that uses one support class only HTTP code uses, and one that core uses too.
 */
final class NoteController
{
    public function __invoke(NoteTitles $titles, NoteCounter $counter, ListedTitles $listed): array
    {
        return [$titles->titles(), $counter->count(), $listed->titles()];
    }
}
