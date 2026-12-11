<?php

declare(strict_types=1);

namespace Tests\Fixtures\Mcp;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;

#[DispatchesCommand(WriteNoteCommand::class)]
final class DuplicateCommandTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return ['text' => $schema->string()->required()];
    }

    protected function command(ToolArgumentSet $arguments): WriteNoteCommand
    {
        $first = new WriteNoteCommand($arguments->text('text'));
        strlen($first->text); // @phpstan-ignore function.resultUnused (the unrelated call the rule must find)

        return new WriteNoteCommand($arguments->text('text'));
    }

    protected function present(mixed $result): ToolResult
    {
        return ToolResult::succeeded(['note_id' => $result]);
    }
}
