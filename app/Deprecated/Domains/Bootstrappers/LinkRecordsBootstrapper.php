<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Bootstrappers;

use App\Deprecated\Domains\Contracts\DomainBootstrapper;
use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Records\Contracts\RecordProviderRegistration;

/**
 * Registers the record providers the domain declares, so Core can read and link its records by alias.
 *
 * @deprecated
 */
final readonly class LinkRecordsBootstrapper implements DomainBootstrapper
{
    public function __construct(private RecordProviderRegistration $providers) {}

    public function __invoke(DomainEntry $domain): void
    {
        foreach ($domain->linkRecords() as $type => $providerClass) {
            $this->providers->register($type, $providerClass);
        }
    }
}
