<?php

declare(strict_types=1);

namespace App\Support\Bootstrappers;

use App\States\Contracts\Work\IncomingWorkRegistry;
use App\Support\Contracts\Domains\DomainBootstrapper;
use App\Support\DomainEntry;

/**
 * Hands a domain's incoming work to the hooks, in the order the domain declares it.
 */
final readonly class IncomingWorkBootstrapper implements DomainBootstrapper
{
    public function __construct(private IncomingWorkRegistry $incoming) {}

    public function __invoke(DomainEntry $domain): void
    {
        foreach ($domain->incomingWork() as $workClass) {
            $this->incoming->register($workClass);
        }
    }
}
