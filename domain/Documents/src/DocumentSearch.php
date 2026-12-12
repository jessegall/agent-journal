<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Documents\Models\Document;
use Override;

/**
 * Finds the document records whose title holds the words.
 */
final readonly class DocumentSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Document::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a document.
     */
    private static function hitOf(Document $document): SearchHit
    {
        return SearchHit::of($document, 'documents.show', "#{$document->number} {$document->title}")->withLine($document->status->value);
    }
}
