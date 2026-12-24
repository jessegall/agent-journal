<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Documents\Data\DocumentCardData;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Models\Document;
use Override;

/**
 * The card of a document, read for all given documents at once.
 */
#[ReloadSignal(DocumentEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Document::class, DocumentCardData::class, isOfferedForDock: true)]
final readonly class DocumentCard extends RecordCard
{
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return Document::offeredQuery()->withBodyStart()->withRevisionCount()->findMany($recordIds);
    }
}
