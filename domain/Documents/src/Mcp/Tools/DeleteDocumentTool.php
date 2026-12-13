<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('documents.mcp.tools.delete.description')]
final class DeleteDocumentTool extends CommandTool
{
    protected string $name = 'documents_delete';

    protected string $command = DeleteDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description(__('documents.mcp.tools.delete.document.description'))->required(),
        ];
    }
}
