<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Models\Document;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('documents_delete')]
#[RequiresSkill('documents')]
#[Policy(Document::class, Authorize::Delete)]
#[Description('documents.mcp.tools.delete.description')]
final class DeleteDocumentTool extends CommandTool
{
    protected string $command = DeleteDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()
                ->description(__('documents.mcp.tools.delete.document.description'))
                ->required(),
        ];
    }
}
