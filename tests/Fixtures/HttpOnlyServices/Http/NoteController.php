<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Notes\Contracts\ListedTitle;
use App\Notes\Support\NoteCounter;
use App\Notes\Support\NoteTitle;

/**
 * A controller that uses one support class only HTTP code uses, and one that core uses too.
 */
final class NoteController
{
    public function __invoke(NoteTitle $titles, NoteCounter $counter, ListedTitle $listed): array
    {
        return [$titles->titles(), $counter->count(), $listed->titles()];
    }
}
