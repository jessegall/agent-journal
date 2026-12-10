<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Concerns\CreatesInSelectedProject;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use App\Projects\Contracts\ProjectDestination;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Enums\UploadType;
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
#[Name('uploads_begin')]
#[DispatchesCommand(BeginUploadCommand::class)]
#[Description('Start a private text upload with its size and SHA-256 digest.')]
final class BeginUploadTool extends JournalWriteTool
{
    use CreatesInSelectedProject;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'type' => $this->caseArgument($schema, UploadType::class)->required(),
            'bytes' => $this->wholeNumberArgument($schema, BeginUploadCommand::BYTE_LIMIT)->required(),
            'digest' => $schema->string()->min(64)->max(64)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): BeginUploadCommand
    {
        $type = $arguments->enum('type', UploadType::class);
        $bytes = $arguments->positiveInteger('bytes', BeginUploadCommand::BYTE_LIMIT);
        $digest = $arguments->text('digest');

        return new BeginUploadCommand(
            type: $type,
            bytes: $bytes,
            digest: $digest,
            projectId: $this->selectedProject(),
        );
    }

    /**
     * @param  Option<RecordIdentity>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $upload = $replied->get();

        return ToolResult::succeeded(['upload_id' => $upload->id]);
    }

    /**
     * The calling agent's project, where the upload's document will belong.
     */
}
