<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('documents_open')]
#[DispatchesCommand(OpenDocumentCommand::class)]
#[Description('Open an exclusive edit on the expected document revision.')]
final class OpenDocumentTool extends DraftWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'doc_id' => $this->referenceSchema($schema),
            'expected_revision' => $schema->integer()->min(1)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): OpenDocumentCommand
    {
        $documentNumber = $arguments->recordReferenceText('doc_id');
        $expectedRevision = $arguments->positiveInteger('expected_revision');

        return new OpenDocumentCommand(
            $documentNumber,
            $expectedRevision,
        );
    }
}
