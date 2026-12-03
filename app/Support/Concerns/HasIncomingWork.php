<?php

declare(strict_types=1);

namespace App\Support\Concerns;

use App\Support\Bootstrappers\IncomingWorkBootstrapper;
use App\Support\Contracts\Domains\DomainBootstrapper;

/**
 * Registers the domain's incoming work at boot.
 */
trait HasIncomingWork
{
    /**
     * @return list<class-string<DomainBootstrapper>>
     */
    protected function bootstrappersHasIncomingWork(): array
    {
        return [IncomingWorkBootstrapper::class];
    }
}
