<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageComponentPaths\Http\Pages;

final class NotePage
{
    public const string COMPONENT = 'notes/Note';

    public function panels(): array
    {
        return [
            'panels/NotePanel',
            'panels/HistoryPanel',
        ];
    }
}
