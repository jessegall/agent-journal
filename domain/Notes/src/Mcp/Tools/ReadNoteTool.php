<?php

declare(strict_types=1);

namespace Domain\Notes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\JournalResource;
use App\Mcp\CommandTool;
use App\Mcp\ToolReceipt;
use Domain\Notes\Commands\ReadNote\ReadNoteCommand;
use Domain\Notes\Models\Note;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent a whole note.
 */
#[Name('notes_read')]
#[Description('notes.mcp.tools.read.description')]
#[Policy(Note::class, Authorize::Read)]
final class ReadNoteTool extends CommandTool
{
    protected string $command = ReadNoteCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['note' => $schema->string()->description(__('notes.mcp.tools.read.note.description'))->required()];
    }

    /**
     * The note with its whole text.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($result instanceof JournalResource) {
            return ToolReceipt::whole($result);
        }

        return parent::outputOf($result);
    }
}
