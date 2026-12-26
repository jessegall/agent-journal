<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\Document;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('documents_update')]
#[RequiresSkill('documents')]
#[Policy(Document::class, Authorize::Update)]
#[Description('documents.mcp.tools.update.description')]
final class UpdateDocumentTool extends DocumentWritingTool
{
    protected string $command = UpdateDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()
                ->description(__('documents.mcp.tools.update.document.description'))
                ->required(),
            'title' => $schema->string()->description(__('documents.mcp.tools.update.title.description')),
            'abstract' => $schema->string()->description(__('documents.mcp.tools.update.abstract.description')),
            'body' => $schema->string()->description(__('documents.mcp.tools.update.body.description')),
            'status' => $schema->string()
                ->enum(DocumentStatus::class)
                ->description(__('documents.mcp.tools.update.status.description')),
        ];
    }
}
