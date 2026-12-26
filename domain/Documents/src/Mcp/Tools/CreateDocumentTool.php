<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Attributes\RequiresSkill;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('documents_create')]
#[RequiresSkill('documents')]
#[Description('documents.mcp.tools.create.description')]
final class CreateDocumentTool extends DocumentWritingTool
{
    protected string $command = CreateDocumentCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('documents.mcp.tools.create.title.description'))->required(),
            'abstract' => $schema->string()
                ->description(__('documents.mcp.tools.create.abstract.description'))
                ->required(),
            'body' => $schema->string()->description(__('documents.mcp.tools.create.body.description'))->required(),
        ];
    }
}
