<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Notifications\Models\Notification;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the notification records whose title holds the words.
 *
 * @extends RecordSearch<Notification>
 */
final readonly class NotificationSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Notification::query()->containingWords($words);
    }

    /**
     * @param  Notification  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'notifications.show', "#{$record->number} {$record->title}")->withLine($record->status->value);
    }
}
