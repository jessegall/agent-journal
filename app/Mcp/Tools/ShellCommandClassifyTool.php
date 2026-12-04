<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Enums\ShellCommandGroup;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

/**
 * Puts a program no rule knows, which the agent ran, into a group of work.
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[Dispatches(ClassifyShellCommandCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
#[Description(
    'Classify a program the journal did not know, which you ran: tool for an installed program with one known job, script for the project\'s own code, test for a test run, check for a check such as a linter, build for a build. Only the group, nothing else.',
)]
final class ShellCommandClassifyTool extends JournalWriteTool
{
    public const string NAME = 'shell_commands_classify';

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'program' => $schema->string()->required(),
            'group' => $this->caseArgument($schema, ShellCommandGroup::class)->required(),
        ];
    }

    protected function command(ToolArguments $arguments): ClassifyShellCommandCommand
    {
        $program = $arguments->text('program');
        $group = $arguments->enum('group', ShellCommandGroup::class);

        return new ClassifyShellCommandCommand($program, $group);
    }

    /**
     * @param  string  $reply
     */
    protected function present(mixed $reply): ToolResult
    {
        return ToolResult::succeeded(['classification' => $reply]);
    }
}
