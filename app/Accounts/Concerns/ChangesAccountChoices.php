<?php

declare(strict_types=1);

namespace App\Accounts\Concerns;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;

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
