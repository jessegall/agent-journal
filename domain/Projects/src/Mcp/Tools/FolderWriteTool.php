<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\Attributes\ToolUse;
use App\Mcp\Attributes\UseWords;
use Domain\Projects\Dto\FolderFile;
use Domain\Projects\Exceptions\FolderFileRefused;
use Domain\Projects\Support\MachineFileDisk;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('folder_write')]
#[ToolUse(ToolType::Write)]
#[Description('projects.mcp.tools.folder_write.description')]
#[UseWords('projects.mcp.tools.folder_write.done')]
final class FolderWriteTool extends FolderTool
{
    /**
     * Writes the whole text, or the text with one piece replaced; gives the new version.
     */
    public function handle(Request $request, CurrentActor $current, MachineFileDisk $files): Response
    {
        $actor = $current->actor();
        $path = $request->string('file_path')->toString();
        $version = $request->string('version')->toString();

        $text = $request->string('text')->toString();

        if ($request->has('replace')) {
            $text = self::textWith($request, $files->read($actor, $path), $path);
        }

        $written = $files->write($actor, $path, $version, $text);

        return Response::json(['version' => $written]);
    }

    /**
     * The text of the file with the one piece replaced; refused when the piece is not in it exactly once.
     */
    private static function textWith(Request $request, FolderFile $file, string $path): string
    {
        $piece = $request->string('replace')->toString();

        if ($request->string('replace')->isEmpty() || substr_count($file->text, $piece) !== 1) {
            throw FolderFileRefused::pieceNotFound($path);
        }

        return str_replace($piece, $request->string('text')->toString(), $file->text);
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'file_path' => $schema->string()->description(__('projects.mcp.tools.folder_write.file_path.description'))->required(),
            'version' => $schema->string()->description(__('projects.mcp.tools.folder_write.version.description'))->required(),
            'text' => $schema->string()->description(__('projects.mcp.tools.folder_write.text.description'))->required(),
            'replace' => $schema->string()->description(__('projects.mcp.tools.folder_write.replace.description')),
        ];
    }
}
