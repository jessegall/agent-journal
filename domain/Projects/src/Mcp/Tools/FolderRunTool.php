<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\StartFolderWork\StartFolderWorkCommand;
use Domain\Projects\Mcp\Tools\Concerns\FollowsFolderWork;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Runs a command in the agent's folder and gives its end, or its id while it still runs.
 */
#[Name('folder_run')]
#[ToolUse(ToolType::Shell)]
#[UseWords('projects.mcp.tools.folder_run.done')]
#[Description('projects.mcp.tools.folder_run.description')]
final class FolderRunTool extends CommandTool
{
    use FollowsFolderWork;

    protected string $command = StartFolderWorkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'line' => $schema->string()->description(__('projects.mcp.tools.folder_run.line.description'))->required(),
        ];
    }
}
