<?php

declare(strict_types=1);

namespace App\Notes\Support;

use Illuminate\Http\RedirectResponse;

/**
 * A support class that answers with an HTTP response, and one only a controller uses.
 */
final class NoteOpener
{
    public function open(): RedirectResponse
    {
        return new RedirectResponse('/notes');
    }
}

final class NoteTitles
{
    public function titles(): array
    {
        return [];
    }
}

final class NoteCounter
{
    public function count(): int
    {
        return 0;
    }
}
