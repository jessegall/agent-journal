<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolData\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Laravel\Mcp\Request;
use Tests\Fixtures\ToolData\NoteDrafter;

final class DraftNoteTool extends CommandTool
{
    protected string $name = 'notes_draft';

    public function __construct(private readonly NoteDrafter $drafter) {}

    protected function commandFor(Request $request): Command
    {
        $text = $request->string('text')->toString();
        $key = $this->drafter->keyOf($text);
        $draft = $this->drafter->draft($key, $request->integer('version'));
        $fixed = $this->drafter->draft('Fixed text.', 1);

        return new DraftNoteCommand($draft, $fixed);
    }
}
