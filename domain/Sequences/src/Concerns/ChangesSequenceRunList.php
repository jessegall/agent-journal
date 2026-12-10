<?php

declare(strict_types=1);

namespace Domain\Sequences\Concerns;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;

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
