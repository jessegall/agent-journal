<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Concerns;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;

/**
 * A share fact that changes what the shares list and its audit show.
 *
 * @phpstan-require-implements ListSubjectFact
 *
 * @deprecated
 */
trait ChangesShareList
{
    /**
     * @return iterable<ListSubject>
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Shares);
    }
}
