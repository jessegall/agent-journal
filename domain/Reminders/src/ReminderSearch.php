<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Reminders\Models\Reminder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the reminder records whose title holds the words.
 *
 * @extends RecordSearch<Reminder>
 */
final readonly class ReminderSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Reminder::query()->containingWords($words);
    }

    /**
     * @param  Reminder  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'reminders.show', "#{$record->number} {$record->title}")->withLine($record->status->value);
    }
}
