<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the inbox records whose label holds the words.
 *
 * @extends RecordSearch<Inbox>
 */
final readonly class InboxSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Inbox::query()->containingWords($words);
    }

    /**
     * @param  Inbox  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'inboxes.show', $record->label);
    }
}
