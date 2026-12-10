<?php

namespace Tests\Fixtures\PageComponentLoads\Http\Pages;

final class NotePage
{
    public function components(): array
    {
        return [
            'pages/notes/NoteText',
            'pages/notes/NoteHistory',
        ];
    }
}
