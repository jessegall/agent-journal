<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('uploads_append')]
#[DispatchesCommand(AppendUploadCommand::class)]
#[Description('Append one UTF-8 chunk at the next zero-based index.')]
final class AppendUploadTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'upload_id' => $this->recordIdArgument($schema),
            'index' => $schema->integer()->min(0)->required(),
            'text' => $schema->string()->min(1)->max(AppendUploadCommand::CHUNK_BYTE_LIMIT)->required(),
            'digest' => $schema->string()->min(64)->max(64)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): AppendUploadCommand
    {
        $uploadId = $arguments->ulid('upload_id');
        $index = $arguments->wholeNumber('index');
        $text = $arguments->text('text');
        $digest = $arguments->text('digest');

        return new AppendUploadCommand(
            $uploadId,
            $index,
            $text,
            $digest,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded([]);
    }
}
