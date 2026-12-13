<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Documents\Data\DocumentCardData;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Models\Document;
use Override;

/**
 * The card of a document, read for all given documents at once.
 */
final readonly class DocumentCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Document::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Document::query()->withRevisionCount()->findMany($recordIds) as $document) {
            $cards[$document->id] = DocumentCardData::from($document);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            DocumentEvent::class,
        ];
    }
}
