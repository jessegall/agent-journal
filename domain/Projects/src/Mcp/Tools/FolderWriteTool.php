<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\UseWords;
use App\Mcp\ToolRefusalReporter;
use Domain\Projects\Data\WriteFolderFileData;
use Domain\Projects\Support\FolderFileWriter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Writes a versioned file in the agent's folder. It waits for the user's machine, so it runs no command.
 */
#[Name('folder_write')]
#[ToolUse(ToolType::Write)]
#[UseWords('projects.mcp.tools.folder_write.done')]
#[Description('projects.mcp.tools.folder_write.description')]
final class FolderWriteTool extends FolderTool
{
    /**
     * Writes the text, and gives the new version of the file; a refusal says why.
     */
    public function handle(
        Request $request,
        CurrentActor $current,
        FolderFileWriter $files,
        ToolRefusalReporter $refusals,
    ): Response {
        try {
            $data = WriteFolderFileData::validateAndCreate($request->all());

            return self::textResponseOf(['version' => $files->write($current->actor(), $data)]);
        } catch (DomainRefusal $refusal) {
            $refusals->report($this, $refusal->getMessage());

            return Response::error($refusal->messageForAgent());
        }
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'file_path' => $schema->string()
                ->description(__('projects.mcp.tools.folder_write.file_path.description'))
                ->required(),
            'version' => $schema->string()
                ->description(__('projects.mcp.tools.folder_write.version.description'))
                ->required(),
            'text' => $schema->string()
                ->description(__('projects.mcp.tools.folder_write.text.description'))
                ->required(),
            'replace' => $schema->string()->description(__('projects.mcp.tools.folder_write.replace.description')),
        ];
    }
}
