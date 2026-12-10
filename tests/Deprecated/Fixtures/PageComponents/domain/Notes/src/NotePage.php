<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageComponents;

use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;

/**
 * Names one component that exists, one under a misspelt owner and one that does not exist.
 */
final class NotePage
{
    public function components(): array
    {
        return [
            new PageComponentData('Notes', 'pages/NoteReader'),
            new PageComponentData('notes', 'pages/NoteReader'),
            $this->relativeComponent('pages/MissingReader'),
        ];
    }
}
