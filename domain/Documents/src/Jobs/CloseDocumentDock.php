<?php

declare(strict_types=1);

namespace Domain\Documents\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Documents\Models\Document;

/**
 * Takes a deleted document out of every dock.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CloseDocumentDock implements Job
{
    public function __construct(public string $documentId) {}

    /**
     * Closes the document's card wherever it is docked.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->closeDock(RecordReference::to(Document::class, $this->documentId));
    }
}
