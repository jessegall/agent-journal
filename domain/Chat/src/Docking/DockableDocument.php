<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Override;

/**
 * A document as a card in a chat.
 */
#[RequiresOptionalDomain(DocumentsDomain::class)]
final readonly class DockableDocument implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $documentId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Document::class, $this->documentId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
