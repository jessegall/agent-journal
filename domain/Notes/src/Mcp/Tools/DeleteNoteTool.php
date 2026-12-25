<?php

declare(strict_types=1);

namespace Domain\Notes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;
use Domain\Notes\Models\Note;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes a note.
 */
#[Name('notes_delete')]
#[Description('notes.mcp.tools.delete.description')]
#[Policy(Note::class, Authorize::Delete)]
final class DeleteNoteTool extends CommandTool
{
    protected string $command = DeleteNoteCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['note' => $schema->string()->description(__('notes.mcp.tools.delete.note.description'))->required()];
    }
}
