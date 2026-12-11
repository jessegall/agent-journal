<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Documents\Models\Document;
use PhpOption\Some;

/**
 * Finds the document records whose title holds the words.
 */
final readonly class DocumentSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $documentRecords = Document::query()->containingWords($words)->limit($limit)->get();

        return array_values($documentRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a document.
     */
    private static function hitOf(Document $document): SearchHit
    {
        $address = route('documents.show', $document->id);
        $record = RecordReference::of($document);
        $statusLine = Some::create($document->status->value);

        return new SearchHit(
            $record,
            "#{$document->number} {$document->title}",
            $statusLine,
            $address,
        );
    }
}
