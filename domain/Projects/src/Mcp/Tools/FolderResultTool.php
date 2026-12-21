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

#[Name('folder_result')]
#[ToolUse(ToolType::Read)]
#[Description('projects.mcp.tools.folder_result.description')]
#[UseWords('projects.mcp.tools.folder_result.done')]
final class FolderResultTool extends FolderTool
{
    /**
     * Gives what the command printed so far and its end, or stops it first.
     */
    public function handle(Request $request, CurrentActor $current, MachineFolder $folder): Response
    {
        $actor = $current->actor();
        $id = $request->string('id')->toString();

        if ($request->boolean('stop')) {
            $folder->stop($actor, $id);
        }

        return self::responseOf($folder->follow($actor, $id), $folder);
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
