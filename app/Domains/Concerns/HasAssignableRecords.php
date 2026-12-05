<?php

declare(strict_types=1);

namespace App\Domains\Concerns;

use App\Assignments\Contracts\AssignableContributor;
use App\Assignments\Contracts\AssigneeContributor;
use App\Assignments\Contracts\AutoAssignmentProvider;
use App\Domains\Bootstrap\Attributes\Rules\RequiresInterface;
use App\Domains\Bootstrappers\AssignableRecordsBootstrapper;
use App\Domains\Contracts\DomainBootstrapper;

/**
 * Boots the records actors may hold, or actor types that hold records a domain declares through its capability
 * interface.
 */
#[RequiresInterface(
    AssignableContributor::class,
    AssigneeContributor::class,
    AutoAssignmentProvider::class,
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
