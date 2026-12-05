<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPages;

final class NoteTerminalPage extends NoteChildPage
{
    public \App\Http\Navigation\Enums\Icon $icon;
}

final class NoteActivityPage extends NoteChildPage
{
    public string $label = 'Activity';
}
