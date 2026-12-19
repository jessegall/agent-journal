<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolData;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Laravel\Mcp\Request;

/**
 * Tags a note, its argument named otherwise than the Data's key.
 */
final class TagNoteTool extends CommandTool
{
    /**
     * Builds the command that tags the note.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $isPinned = $request->boolean('pinned');
        $data = TagNoteData::validateAndCreate(['isPinned' => $isPinned]);

        return new TagNoteCommand($actor->actorId(), $data);
    }
}
