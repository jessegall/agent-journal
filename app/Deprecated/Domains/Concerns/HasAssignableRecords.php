<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Concerns;

use App\Deprecated\Assignments\Contracts\AssignableContributor;
use App\Deprecated\Assignments\Contracts\AssigneeContributor;
use App\Deprecated\Domains\Bootstrap\Attributes\Rules\RequiresInterface;
use App\Deprecated\Domains\Bootstrappers\AssignableRecordsBootstrapper;
use App\Deprecated\Domains\Contracts\DomainBootstrapper;

/**
 * Boots the records actors may hold, or actor types that hold records a domain declares through its capability
 * interface.
 *
 * @deprecated
 */
#[RequiresInterface(
    AssignableContributor::class,
    AssigneeContributor::class,
)]
trait HasAssignableRecords
{
    /**
     * @return list<class-string<DomainBootstrapper>>
     */
    protected function bootstrappersHasAssignableRecords(): array
    {
        return [AssignableRecordsBootstrapper::class];
    }
}
