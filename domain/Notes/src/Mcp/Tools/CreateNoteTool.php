<?php

declare(strict_types=1);

namespace Domain\Notes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Keeps a fact with a project.
 */
#[Name('notes_create')]
#[Description('notes.mcp.tools.create.description')]
final class CreateNoteTool extends CommandTool
{
    protected string $command = CreateNoteCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('notes.mcp.tools.create.title.description'))->required(),
            'text' => $schema->string()->description(__('notes.mcp.tools.create.text.description'))->required(),
            'project' => $schema->string()->description(__('notes.mcp.tools.create.project.description')),
        ];
    }
}
