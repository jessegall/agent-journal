<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\SwitchAgentProject\SwitchAgentProjectCommand;
use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * project_switch: work in another of your projects from your next command on.
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('project_switch')]
#[Dispatches(SwitchAgentProjectCommand::class)]
#[VisibleToProfiles(
    DiscoveryProfile::MainAgent,
    DiscoveryProfile::ReadOnlySubagent,
    DiscoveryProfile::WritingSubagent,
)]
#[Description(
    'Work in another of your projects from your next command on: give project_id from projects_list and the revision '
    .'projects_list showed as seen_revision. Your commands then run in its folder, which the result names; use '
    .'absolute paths for file tools. Your records and holdings stay where they are.',
)]
final class ProjectSwitchTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'project_id' => $this->recordIdArgument($schema),
            'seen_revision' => $schema->integer()->min(0)->required(),
        ];
    }

    protected function command(ToolArguments $arguments): SwitchAgentProjectCommand
    {
        return new SwitchAgentProjectCommand($arguments->ulid('project_id'), $arguments->wholeNumber('seen_revision'));
    }

    protected function present(mixed $switched): ToolResult
    {
        return ToolResult::succeeded([
            'project_id' => $switched->projectId,
            'folder' => $switched->folder,
            'revision' => $switched->revision,
        ], []);
    }
}
