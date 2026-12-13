<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Scripts\Models\Script;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the scripts whose name holds the words.
 *
 * @extends RecordSearch<Script>
 */
final readonly class ScriptSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Script::query()->containingWords($words);
    }

    /**
     * @param  Script  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'scripts.show', $record->name);
    }
}
