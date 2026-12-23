<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\ToolUse;
use App\Mcp\Attributes\UseWords;
use Domain\Projects\Commands\StopFolderWork\StopFolderWorkCommand;
use Domain\Projects\Support\MachineFolder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('folder_result')]
#[ToolUse(ToolType::Read)]
#[UseWords('projects.mcp.tools.folder_result.done')]
#[Description('projects.mcp.tools.folder_result.description')]
final class FolderResultTool extends FolderTool
{
    /**
     * Gives what the command printed so far and its end. An agent that knows no folder_stop yet can still stop it here.
     */
    public function handle(
        Request $request,
        CurrentActor $current,
        MachineFolder $folder,
        CommandBus $commands,
    ): Response {
        $id = $request->string('id')->toString();

        if ($request->boolean('stop')) {
            $commands->dispatch(new StopFolderWorkCommand($id));
        }

        $work = $folder->follow($current->actor(), $id);

        return Response::json($folder->reportOf($work));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description(__('projects.mcp.tools.folder_result.id.description'))->required(),
            'stop' => $schema->boolean()->description(__('projects.mcp.tools.folder_result.stop.description')),
        ];
    }
}
