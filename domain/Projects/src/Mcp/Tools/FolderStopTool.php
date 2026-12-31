<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\StopFolderWork\StopFolderWorkCommand;
use Domain\Projects\Mcp\Tools\Concerns\FollowsFolderWork;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Stops a command the agent started in its folder.
 */
#[Name('folder_stop')]
#[ToolUse(ToolType::Shell)]
#[UseWords('projects.mcp.tools.folder_stop.done')]
#[Description('projects.mcp.tools.folder_stop.description')]
#[MostQueries(167, 'it looks again and again whether the machine has stopped the command', alike: 82)]
final class FolderStopTool extends CommandTool
{
    use FollowsFolderWork;

    protected string $command = StopFolderWorkCommand::class;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        return new StopFolderWorkCommand($request->string('id')->toString());
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description(__('projects.mcp.tools.folder_stop.id.description'))->required(),
        ];
    }
}
