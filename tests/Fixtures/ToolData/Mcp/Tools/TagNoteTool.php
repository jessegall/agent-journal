<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolData\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Laravel\Mcp\Request;

final class TagNoteTool extends CommandTool
{
    protected string $name = 'notes_tag';

    protected function commandFor(Request $request): Command
    {
        $note = NoteData::from($request);
        $label = LabelData::validateAndCreate($request->all());
        $tags = $request->array('tags');

        $data = TagNoteData::validateAndCreate(['tags' => $tags]);
        $author = new NoteAuthorData($request->string('author')->toString());

        return new TagNoteCommand($note, $label, $data, $author, self::colorOf($request));
    }

    private static function colorOf(Request $request): NoteColorData
    {
        $color = $request->string('color')->toString();

        // The value the request names.
        return NoteColorData::named($color);
    }

    private static function outputNoteOf(object $note): NoteData
    {
        return NoteData::from($note);
    }

    private static function summaryFor(Request $request): NoteData
    {
        $noteId = $request->string('note')->toString();
        $note = Note::query()->findOrFail($noteId);

        return NoteData::from($note);
    }
}
