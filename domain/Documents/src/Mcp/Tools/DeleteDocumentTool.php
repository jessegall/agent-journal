<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a document.')]
final class DeleteDocumentTool extends CommandTool
{
    protected string $name = 'documents_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The id of the document.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the document.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteDocumentCommand($actor->getKey(), $request->string('document')->toString());
    }
}
