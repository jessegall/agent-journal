<?php

namespace Tests\Fixtures\ClosedHookPoints;

use Tests\Fixtures\ClosedHookPoints\Enums\NotePanel;

abstract class NotePage
{
    abstract protected static function panel(): NotePanel;
}

interface NoteBoard
{
    public function noteCount(): int;

    public function open(NotePanel $panel): void;
}

final class NoteTerminalPage extends NotePage
{
    protected static function panel(): NotePanel
    {
        return NotePanel::Terminal;
    }
}
