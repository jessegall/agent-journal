<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a document; what is left out stays.')]
final class UpdateDocumentTool extends CommandTool
{
    protected string $name = 'documents_update';

    /**
     * The arguments the tool takes.
     */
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

    /**
     * Builds the command that updates the document.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['title', 'abstract', 'body', 'status']);
        $data = UpdateDocumentData::validateAndCreate($changes);

        return new UpdateDocumentCommand($actor->getKey(), $request->string('document')->toString(), $data);
    }
}
