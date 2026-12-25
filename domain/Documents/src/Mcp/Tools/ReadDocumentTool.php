<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Documents\Commands\ReadDocument\ReadDocumentCommand;
use Domain\Documents\Enums\DocumentScope;
use Domain\Documents\Models\Document;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent part of a published document and records the link.
 */
#[Name('documents_read')]
#[Description('documents.mcp.tools.read.description')]
#[Policy(Document::class, Authorize::Read)]
final class ReadDocumentTool extends CommandTool
{
    protected string $command = ReadDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()
                ->description(__('documents.mcp.tools.read.document.description'))
                ->required(),
            'scope' => $schema->string()
                ->enum(DocumentScope::class)
                ->description(__('documents.mcp.tools.read.scope.description'))
                ->required(),
            'chapter' => $schema->string()->description(__('documents.mcp.tools.read.chapter.description')),
            'fromLine' => $schema->integer()->description(__('documents.mcp.tools.read.from_line.description')),
            'revision' => $schema->integer()->description(__('documents.mcp.tools.read.revision.description')),
            'toLine' => $schema->integer()->description(__('documents.mcp.tools.read.to_line.description')),
        ];
    }
}
