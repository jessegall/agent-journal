<?php

declare(strict_types=1);

namespace Domain\Documents\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Documents\Marks\CreatedDocumentMark;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Models\Document;

/**
 * Writes in the chat of the run that a document was created, with the title of the document, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewDocument implements Job
{
    /**
     * @param  string  $documentId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $documentId, public Option $origin = new None()) {}

    /**
     * Writes the mark; nothing for a document made outside a run, or one that is gone.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            foreach (Document::query()->whereKey($this->documentId)->option() as $document) {
                $chat->mark(
                    $origin,
                    self::class,
                    CreateDocumentTool::class,
                    $document->id,
                    CreatedDocumentMark::KEY,
                    $document->title,
                    openedRecord: new Some(RecordReference::of($document)),
                );
            }
        }
    }
}
