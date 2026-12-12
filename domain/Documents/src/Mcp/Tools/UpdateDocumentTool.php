<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Enums\DocumentStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a document; what is left out stays.')]
final class UpdateDocumentTool extends CommandTool
{
    protected string $name = 'documents_update';

    protected string $command = UpdateDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The id of the document.')->required(),
            'title' => $schema->string()->description('The title, in one line.'),
            'abstract' => $schema->string()->description('What it says, in one line.'),
            'body' => $schema->string()->description('The whole text, in Markdown.'),
            'status' => $schema->string()->enum(DocumentStatus::class)->description('The new status.'),
        ];
    }
}
