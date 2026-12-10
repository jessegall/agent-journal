<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * Writes the reader of a program the agent classified: the rules that turn its output into a result.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(WriteShellCommandReaderCommand::class)]
#[Description(
    'Write the reader of a program you classified, which turns its output into a result: the program and the reader definition, {"rules": [{"role": "...", "pattern": "..."}], "failure_field": "..."}. Read the journal-shell-readers skill first.',
)]
final class ShellCommandWriteReaderTool extends JournalWriteTool
{
    public const string NAME = 'shell_commands_write_reader';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'program' => $schema->string()->required(),
            'definition' => $schema->object()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): WriteShellCommandReaderCommand
    {
        $program = $arguments->text('program');
        $reader = $arguments->data('definition', ReaderDefinition::class);

        return new WriteShellCommandReaderCommand(program: $program, reader: $reader);
    }

    /**
     * @param  Option<RecordIdentity>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $classification = $replied->get();

        return ToolResult::succeeded(['classification' => $classification->id]);
    }
}
