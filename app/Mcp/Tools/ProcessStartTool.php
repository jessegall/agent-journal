<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArguments;
use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Exceptions\StartProcessRefused;
use App\Shell\Enums\ShellCommandGroup;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * Starts one plain command in the agent's own container, watched by the journal, and answers its output number at once.
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[Dispatches(StartProcessCommand::class)]
#[Description(
    'Start one command of plain words in your container, such as a build or a test, and get its output number at once; read it with outputs_read. No pipes, lists, redirects or shell builtins.',
)]
final class ProcessStartTool extends JournalWriteTool
{
    public const string NAME = 'start_process';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'command' => $schema->string()->required(),
            'folder' => $schema->string(),
            'group' => $this->caseArgument($schema, ShellCommandGroup::class)
                ->description('What the command is: tool, script, test, check or build; it classifies a program the journal does not know.')
                ->required(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        $line = $arguments->text('command');
        $folder = $arguments->optionalText('folder');
        $group = $arguments->enum('group', ShellCommandGroup::class);

        return new StartProcessCommand($line, $group, $folder);
    }

    protected function present(mixed $commandReply): ToolResult
    {
        if ($commandReply instanceof ProcessRefusalData) {
            throw StartProcessRefused::refused($commandReply->code, $commandReply->message);
        }

        return ToolResult::succeeded(['output' => $commandReply]);
    }
}
