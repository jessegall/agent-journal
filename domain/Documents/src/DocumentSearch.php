<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the document records whose title holds the words.
 *
 * @extends RecordSearch<Document>
 */
final readonly class DocumentSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Document::query()->containingWords($words);
    }

    /**
     * @param  Document  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'documents.show', "#{$record->number} {$record->title}")->withLine($record->status->value);
    }
}
