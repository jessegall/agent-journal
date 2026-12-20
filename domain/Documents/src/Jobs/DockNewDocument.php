<?php

declare(strict_types=1);

namespace Domain\Documents\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Documents\Models\Document;
use Override;

/**
 * Docks a new document in the chat its writer works in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewDocument implements Job
{
    use DocksNewRecord;

    public function __construct(public string $documentId) {}

    /**
     * The new document.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(Document::class, $this->documentId);
    }
}
