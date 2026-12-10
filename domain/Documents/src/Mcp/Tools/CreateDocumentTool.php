<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a document with the next document number.')]
final class CreateDocumentTool extends CommandTool
{
    protected string $name = 'documents_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The title, in one line.')->required(),
            'abstract' => $schema->string()->description('What it says, in one line.')->required(),
            'body' => $schema->string()->description('The whole text, in Markdown.')->required(),
        ];
    }

    /**
     * Builds the command that creates the document.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $abstract = $request->string('abstract')->toString();
        $body = $request->string('body')->toString();
        $data = CreateDocumentData::validateAndCreate(['title' => $title, 'abstract' => $abstract, 'body' => $body]);

        return new CreateDocumentCommand($actor->getKey(), $data);
    }
}
