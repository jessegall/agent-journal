<?php

declare(strict_types=1);

namespace Tests\Fixtures\LivePageProps;

use App\Http\Pages\PageObject;
use Inertia\LiveProp;

final class NoteWindowPage extends PageObject
{
    public function notes(): LiveProp
    {
        return new LiveProp(fn () => [], 'note.changed', 'notes');
    }

    public function component(): string
    {
        return 'notes/NoteWindow';
    }
}
