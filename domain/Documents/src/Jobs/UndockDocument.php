<?php

declare(strict_types=1);

namespace Domain\Documents\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Documents\Models\Document;

/**
 * Takes a deleted document out of every dock.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockDocument implements DisplayOnly, Job
{
    public function __construct(public string $documentId) {}

    /**
     * Closes the document's card wherever it is docked.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undock(RecordReference::to(Document::class, $this->documentId));
    }
}
