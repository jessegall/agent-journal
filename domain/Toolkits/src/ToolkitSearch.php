<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds catalogue entries by the words of their name and key.
 *
 * @extends RecordSearch<ToolkitEntry>
 */
final readonly class ToolkitSearch extends RecordSearch
{
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return ToolkitEntry::query()->available()->containingWords($words);
    }

    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'toolkits.show', $record->name)
            ->withLine($record->type->label())
            ->withAddress(ToolkitListFilter::addressOf($record));
    }
}
