<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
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
#[Name('uploads_commit')]
#[DispatchesCommand(CommitUploadCommand::class)]
#[Description('Verify all bytes and seal the upload.')]
final class CommitUploadTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'upload_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CommitUploadCommand
    {
        return new CommitUploadCommand($arguments->ulid('upload_id'));
    }

    /**
     * @param  Option<RecordIdentity>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $attachment = $replied->get();

        return ToolResult::succeeded(['attachment_id' => $attachment->id]);
    }
}
