<?php

declare(strict_types=1);

namespace App\Notes;

use App\Notes\Support\NoteCounter;

/**
 * Core code that uses the counter too.
 */
final class NoteReport
{
    public function __construct(private NoteCounter $counter) {}
}
