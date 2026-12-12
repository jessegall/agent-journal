<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Reminders\Models\Reminder;
use Override;

/**
 * Finds the reminder records whose title holds the words.
 */
final readonly class ReminderSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Reminder::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a reminder.
     */
    private static function hitOf(Reminder $reminder): SearchHit
    {
        return SearchHit::of($reminder, 'reminders.show', "#{$reminder->number} {$reminder->title}")->withLine($reminder->status->value);
    }
}
