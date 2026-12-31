<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\UseWords;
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
#[MostQueries(164, 'it looks again and again whether the machine has answered', alike: 81)]
final class FolderResultTool extends FolderTool
{
    /**
     * Gives what the command printed so far and its end.
     */
    public function handle(
        Request $request,
        CurrentActor $current,
        MachineFolder $folder,
    ): Response {
        $work = $folder->follow($current->actor(), $request->string('id')->toString());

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
        ];
    }
}
