<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Unit\Events;

use App\Deprecated\Http\Enums\PageData;
use Domain\Reminders\Events\ReminderChanged;
use Domain\Reminders\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsListSubjects;

/**
 * A new reminder refreshes the reminders list and no other.
 */
final class RemindersListSubjectsTest extends TestCase
{
    use AssertsListSubjects;

    public function test_a_new_reminder_refreshes_the_reminders_list(): void
    {
        $this->assertChangesOnlyLists(new ReminderChanged('reminder'), PageData::Reminders);
    }
}
