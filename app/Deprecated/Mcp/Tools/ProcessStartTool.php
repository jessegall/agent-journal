<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Exceptions\StartProcessRefused;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * Starts one plain command in the agent's own container, watched by the journal, and answers its output number at once.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(StartProcessCommand::class)]
#[Description(
    'Start one command in your container, such as a build or a test, with a name the user reads on its card, and get its output number at once; read it with outputs_read. The line runs as given in your shell, one command only: no list of commands and no pipe (a pipe is dropped). Read the journal-processes skill first.',
)]
final class ProcessStartTool extends JournalWriteTool
{
    public const string NAME = 'start_process';

    public function __construct(private readonly CurrentProject $projects) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'command' => $schema->string()->required(),
            'name' => $schema->string()
                ->description('What the process is, in the words its card shows: frontend test suite, download the podcast.')
                ->required(),
            'folder' => $schema->string(),
            'reader' => $schema->object()
                ->description('Optional: a reader for the program when none matches, {"rules": [...], "failure_field": "..."}; see the journal-shell-readers skill.'),
            'group' => $this->caseArgument($schema, ShellCommandGroup::class)
                ->description('What the command is: tool, script, test, check or build; it classifies a program the journal does not know.')
                ->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        $line = $arguments->text('command');
        $folder = $arguments->optionalString('folder');
        $name = $arguments->text('name');
        $group = $arguments->enum('group', ShellCommandGroup::class);
        $reader = $arguments->optionalData('reader', ReaderDefinition::class);

        return new StartProcessCommand(line: $line, name: $name, group: $group, folder: $folder, reader: $reader, projectSelectionKey: $this->projects->selection()->key());
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commandReply = $replied->get();

        if ($this->isProcessRefusalData($commandReply)) {
            throw StartProcessRefused::refused($commandReply->code, $commandReply->message);
        }

        return ToolResult::succeeded($commandReply);
    }

    /** @phpstan-assert-if-true ProcessRefusalData $commandReply */
    private function isProcessRefusalData(mixed $commandReply): bool
    {
        return $commandReply instanceof ProcessRefusalData;
    }
}
