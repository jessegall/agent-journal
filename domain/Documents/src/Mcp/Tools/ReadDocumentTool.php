<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Contracts\Documents\DocumentReader;
use Domain\Documents\Enums\PublicationView;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('documents_read')]
#[Description('Read a document summary, body range, revisions or comments.')]
final class ReadDocumentTool extends PublicationReadTool
{
    public function __construct(private readonly DocumentReader $documents) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'doc_id' => $this->referenceSchema($schema),
            'view' => $this->caseArgument($schema, PublicationView::class),
            'revision' => $schema->integer()->min(1),
            ...$this->rangeSchema($schema),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->documents->document($arguments->recordReference('doc_id'), $arguments);
    }
}
