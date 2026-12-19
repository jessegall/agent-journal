<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolData;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Laravel\Mcp\Request;

/**
 * Creates a note, reading its arguments by their own names.
 */
final class CreateNoteTool extends CommandTool
{
    /**
     * Builds the command that creates the note.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $data = CreateNoteData::validateAndCreate(['title' => $title, 'body' => $request->get('body')]);

        return new CreateNoteCommand($actor->actorId(), $data);
    }
}
