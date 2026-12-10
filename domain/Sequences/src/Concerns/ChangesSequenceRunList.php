<?php

declare(strict_types=1);

namespace Domain\Sequences\Concerns;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;

/**
 * A sequence run fact that changes the runs list and the selected run, never the definitions list.
 *
 * @phpstan-require-implements ListSubjectFact
 *
 * @deprecated
 */
trait ChangesSequenceRunList
{
    /**
     * @return iterable<ListSubject>
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::SequenceRuns);
    }
}
