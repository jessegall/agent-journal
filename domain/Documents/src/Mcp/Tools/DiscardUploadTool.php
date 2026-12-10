<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Documents\Commands\DiscardUpload\DiscardUploadCommand;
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
#[IsDestructive(true)]
#[Name('uploads_discard')]
#[DispatchesCommand(DiscardUploadCommand::class)]
#[Description('Discard a private upload and its chunks.')]
final class DiscardUploadTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'upload_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): DiscardUploadCommand
    {
        return new DiscardUploadCommand($arguments->ulid('upload_id'));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded([]);
    }
}
