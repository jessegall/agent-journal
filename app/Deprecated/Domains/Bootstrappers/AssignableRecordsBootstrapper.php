<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Bootstrappers;

use App\Deprecated\Assignments\Contracts\AssignmentRegistration;
use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Domains\DomainEntry;

/**
 * Registers the record types a domain lets actors hold and the actor types it adds as holders.
 *
 * @deprecated
 */
final readonly class AssignableRecordsBootstrapper implements DomainBootstrapper
{
    public function __construct(private AssignmentRegistration $assignments) {}

    public function __invoke(DomainEntry $domain): void
    {
        foreach ($domain->assignableRecords() as $type => $providerClass) {
            $this->assignments->registerRecord($type, $providerClass);
        }

        foreach ($domain->assignees() as $assignees) {
            $this->assignments->registerAssignees($assignees);
        }
    }
}
