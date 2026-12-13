<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the task records whose title holds the words.
 *
 * @extends RecordSearch<Task>
 */
final readonly class TaskSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Task::query()->containingWords($words);
    }

    /**
     * @param  Task  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'tasks.show', "#{$record->number} {$record->title}")->withLine($record->status->value);
    }
}
