<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\ToolUse;
use App\Mcp\Attributes\UseWords;
use Domain\Projects\Support\MachineFolder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('folder_run')]
#[ToolUse(ToolType::Shell)]
#[Description('projects.mcp.tools.folder_run.description')]
#[UseWords('projects.mcp.tools.folder_run.done')]
final class FolderRunTool extends FolderTool
{
    /**
     * Runs the command and gives its end, or its id while it still runs.
     */
    public function handle(Request $request, CurrentActor $current, MachineFolder $folder): Response
    {
        $work = $folder->run($current->actor(), $request->string('line')->toString());

        return self::responseOf($work, $folder);
    }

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
