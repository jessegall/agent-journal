<?php

declare(strict_types=1);

namespace Domain\TestExtension\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('test_notes_add')]
#[Description('test_extension.tools.add.description')]
final class AddNoteTool extends CommandTool
{
    protected string $command = CreateTestNoteCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('test_extension.tools.add.title'))->required(),
        ];
    }

    /**
     * Says only that the note is written.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return __('core.mcp.command_tool.done');
    }

    /**
     * The command that writes the note.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        return new CreateTestNoteCommand(CreateNoteData::new($request->string('title')->toString()));
    }
}
