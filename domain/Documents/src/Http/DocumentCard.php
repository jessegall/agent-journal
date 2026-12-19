<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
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
final readonly class DocumentCard extends RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Document::class;
    }

    #[Override]
    public static function isOfferedForDock(): bool
    {
        return true;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return DocumentCardData::class;
    }

    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return Document::query()->withRevisionCount()->findMany($recordIds);
    }
}
