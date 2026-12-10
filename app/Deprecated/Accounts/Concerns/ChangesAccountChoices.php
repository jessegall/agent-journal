<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Concerns;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;

/**
 * An account fact that changes the accounts list, the integrations, and every place an account is picked.
 *
 * @phpstan-require-implements ListSubjectFact
 *
 * @deprecated
 */
trait ChangesAccountChoices
{
    /**
     * @return iterable<ListSubject>
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Accounts);
        yield ListSubject::of(PageData::Integrations);
        yield ListSubject::of(PageData::Projects);
    }
}
