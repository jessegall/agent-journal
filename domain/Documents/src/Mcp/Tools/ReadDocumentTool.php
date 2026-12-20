<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\JournalTool;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Enums\DocumentPart;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\AgentDocumentLinker;
use Domain\Documents\Support\DocumentPartReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('documents.mcp.tools.read.description')]
final class ReadDocumentTool extends JournalTool
{
    protected string $name = 'documents_read';

    /**
     * Gives the part of the document that was asked for and links the document to the agent that read it.
     */
    public function handle(
        Request $request,
        RecordTypeRegistry $records,
        DocumentPartReader $parts,
        AgentDocumentLinker $linker,
        CurrentActor $current,
    ): Response {
        $documentId = $records->idOf(Document::class, $request->string('document')->toString());
        $document = Document::query()->findOrFail($documentId);

        try {
            $reading = $parts->read($document->asResource(), ReadDocumentData::from($request));
        } catch (DocumentRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        $linker->link($document->id, $current->actor()->actorId());

        return Response::json($reading);
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description(__('documents.mcp.tools.read.document.description'))->required(),
            'part' => $schema->string()->enum(DocumentPart::class)->description(__('documents.mcp.tools.read.part.description'))->required(),
            'chapter' => $schema->string()->description(__('documents.mcp.tools.read.chapter.description')),
            'fromLine' => $schema->integer()->description(__('documents.mcp.tools.read.from_line.description')),
            'toLine' => $schema->integer()->description(__('documents.mcp.tools.read.to_line.description')),
        ];
    }
}
