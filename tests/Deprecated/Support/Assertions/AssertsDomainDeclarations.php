<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions;

use App\Deprecated\Domains\Domain;

/**
 * Pins what a domain declares: it describes itself and requires only the domains that were approved, so a new
 * requirement is a visible decision.
 */
trait AssertsDomainDeclarations
{
    /**
     * @param  list<class-string<Domain>>  $requires
     */
    private function assertDeclares(Domain $domain, array $requires): void
    {
        $this->assertNotSame('', $domain->description());
        $this->assertSame($requires, $domain->requires());
    }
}
