<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Enums\DocumentScope;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\DocumentScopeReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('documents_read')]
#[Description('documents.mcp.tools.read.description')]
final class ReadDocumentTool extends JournalTool
{
    /**
     * Gives the requested part of the document and links the document to the agent that read it.
     */
    public function handle(
        Request $request,
        RecordTypeRegistry $records,
        DocumentScopeReader $scopes,
        AgentsApi $agents,
        CurrentActor $current,
    ): Response {
        $documentId = $records->idOf(Document::class, $request->string('document')->toString());
        $document = Document::offeredQuery()->findOrFail($documentId);

        try {
            $reading = $scopes->read($document->asResource(), ReadDocumentData::from($request));
        } catch (DocumentRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        $agents->linkRecord(RecordReference::of($document), $current->actor()->actorId());

        return Response::json($reading);
    }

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
            'toLine' => $schema->integer()->description(__('documents.mcp.tools.read.to_line.description')),
        ];
    }
}
