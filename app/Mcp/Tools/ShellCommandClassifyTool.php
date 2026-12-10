<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Projects\Contracts\CurrentProject;
use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Enums\ShellCommandGroup;
use App\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use PhpOption\Option;

/**
 * Puts a program no rule knows, which the agent ran, into a group of work.
 *
 * @deprecated
 */
#[Name(self::NAME)]
#[IsDestructive(false)]
#[DispatchesCommand(ClassifyShellCommandCommand::class)]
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

    public function __construct(private readonly CurrentProject $projects) {}

    protected function command(ToolArgumentSet $arguments): ClassifyShellCommandCommand
    {
        $program = $arguments->text('program');
        $group = $arguments->enum('group', ShellCommandGroup::class);

        $projectSelectionKey = $this->projects->selection()->key();

        return new ClassifyShellCommandCommand(program: $program, group: $group, projectSelectionKey: $projectSelectionKey);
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
