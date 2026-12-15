<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Documents\Data\DocumentCardData;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The card of a document, read for all given documents at once.
 */
final readonly class DocumentCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Document::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return DocumentCardData::class;
    }

    #[Override]
    protected function query(): Builder
    {
        return Document::query()->withRevisionCount();
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            DocumentEvent::class,
        ];
    }
}
