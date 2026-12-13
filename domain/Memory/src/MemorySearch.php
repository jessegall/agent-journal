<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Memory\Models\Memory;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the memory records whose text holds the words.
 *
 * @extends RecordSearch<Memory>
 */
final readonly class MemorySearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Memory::query()->containingWords($words);
    }

    /**
     * @param  Memory  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'memories.show', "#{$record->number} {$record->text}")->withLine($record->status->value);
    }
}
