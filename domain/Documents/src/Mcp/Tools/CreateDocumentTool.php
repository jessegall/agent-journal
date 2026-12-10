<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use App\Projects\Contracts\ProjectDestination;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Support\Mcp\Concerns\PublicationArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\None;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('documents_create')]
#[DispatchesCommand(CreateDocumentCommand::class)]
#[Description('Publish a document from text or one sealed upload.')]
final class CreateDocumentTool extends JournalWriteTool
{
    use PublicationArguments;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return $this->newPublicationSchema($schema);
    }

    protected function command(ToolArgumentSet $arguments): CreateDocumentCommand
    {
        $title = $arguments->text('title');
        $abstract = $arguments->text('abstract');
        $body = $arguments->optionalString('body');

        $ownerKey = $this->ownerKey();
        $relatedRecords = $this->sources($arguments);
        $uploadId = $arguments->optionalUlid('upload_id');

        return new CreateDocumentCommand(
            $title,
            $abstract,
            $body,
            $ownerKey,
            $relatedRecords,
            $uploadId,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $document = $replied->get();

        return ToolResult::succeeded([
            'doc_id' => $document->number,
            'document_id' => $document->id,
            'revision' => $document->revision,
        ]);
    }

    /**
     * The key of the calling agent's project, which the document belongs to.
     */
    private function ownerKey(): string
    {
        return $this->destination->ownerFor(None::create())->key();
    }
}
