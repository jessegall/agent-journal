<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Reminders\Models\Reminder;
use PhpOption\Some;

/**
 * Finds the reminder records whose title holds the words.
 */
final readonly class ReminderSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $reminderRecords = Reminder::query()->matching($words)->limit($limit)->get();

        return array_values($reminderRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a reminder.
     */
    private static function hitOf(Reminder $reminder): SearchHit
    {
        return new SearchHit(RecordReference::of($reminder), "#{$reminder->number} {$reminder->title}", Some::create($reminder->status->value));
    }
}
