<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Concerns;

use App\Deprecated\Domains\Bootstrappers\LinkRecordsBootstrapper;
use App\Deprecated\Domains\Contracts\DomainBootstrapper;

/**
 * Boots the record providers a domain declares through LinkRecordProvider.
 *
 * @deprecated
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
