<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Domains\Bootstrappers\LinkRecordsBootstrapper;
use App\Domains\Contracts\DomainBootstrapper;

/**
 * Boots the record providers a domain declares through LinkRecordProvider.
 */
trait HasLinkRecords
{
    /**
     * @return list<class-string<DomainBootstrapper>>
     */
    protected function bootstrappersHasLinkRecords(): array
    {
        return [LinkRecordsBootstrapper::class];
    }
}
