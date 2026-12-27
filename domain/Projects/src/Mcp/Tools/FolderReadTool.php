<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\UseWords;
use Domain\Projects\Support\MachineFileDisk;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('folder_read')]
#[ToolUse(ToolType::Read)]
#[UseWords('projects.mcp.tools.folder_read.done')]
#[Description('projects.mcp.tools.folder_read.description')]
final class FolderReadTool extends FolderTool
{
    /**
     * Gives the text of the file with its version.
     */
    public function handle(Request $request, CurrentActor $current, MachineFileDisk $files): Response
    {
        $file = $files->read($current->actor(), $request->string('file_path')->toString());

        return Response::json([
            'version' => $file->version,
            'text' => $file->text,
        ]);
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'file_path' => $schema->string()
                ->description(__('projects.mcp.tools.folder_read.file_path.description'))
                ->required(),
        ];
    }
}
