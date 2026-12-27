<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\WriteFolderFile\WriteFolderFileCommand;
use Domain\Projects\Mcp\Tools\Concerns\RegistersForFolderAgents;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Writes a versioned file in the agent's folder.
 */
#[Name('folder_write')]
#[ToolUse(ToolType::Write)]
#[UseWords('projects.mcp.tools.folder_write.done')]
#[Description('projects.mcp.tools.folder_write.description')]
final class FolderWriteTool extends CommandTool
{
    use RegistersForFolderAgents;

    protected string $command = WriteFolderFileCommand::class;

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
