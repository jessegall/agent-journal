<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a document with the next document number.')]
final class CreateDocumentTool extends CommandTool
{
    protected string $name = 'documents_create';

    protected string $command = CreateDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The title, in one line.')->required(),
            'abstract' => $schema->string()->description('What it says, in one line.')->required(),
            'body' => $schema->string()->description('The whole text, in Markdown.')->required(),
        ];
    }
}
