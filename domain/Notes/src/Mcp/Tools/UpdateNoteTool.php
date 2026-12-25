<?php

declare(strict_types=1);

namespace Domain\Notes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Models\Note;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Changes a note.
 */
#[Name('notes_update')]
#[Description('notes.mcp.tools.update.description')]
#[Policy(Note::class, Authorize::Update)]
final class UpdateNoteTool extends CommandTool
{
    protected string $command = UpdateNoteCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'note' => $schema->string()->description(__('notes.mcp.tools.update.note.description'))->required(),
            'title' => $schema->string()->description(__('notes.mcp.tools.update.title.description')),
            'text' => $schema->string()->description(__('notes.mcp.tools.update.text.description')),
            'project' => $schema->string()->description(__('notes.mcp.tools.update.project.description')),
        ];
    }
}
