<?php

declare(strict_types=1);

namespace Domain\Reminders\Concerns;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;

/**
 * A reminder fact that changes what the reminders list shows.
 *
 * @phpstan-require-implements ListSubjectFact
 *
 * @deprecated
 */
trait ChangesReminderList
{
    /**
     * @return iterable<ListSubject>
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Reminders);
    }
}
