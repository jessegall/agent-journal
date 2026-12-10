<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Contracts;

use App\Deprecated\Http\Dtos\ListSubject;

/**
 * A committed fact that changes which records lists show: it names every list query it changed, before and after.
 *
 * @deprecated
 */
interface ListSubjectFact
{
    /**
     * @return iterable<ListSubject>
     */
    public function listSubjects(): iterable;
}
