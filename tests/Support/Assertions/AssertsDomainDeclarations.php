<?php

declare(strict_types=1);

namespace Tests\Support\Assertions;

use App\Support\Domain;

/**
 * Pins what a domain declares: it describes itself, requires only the domains that were approved, and exports the
 * listed types by short class name, so publishing a type or a new requirement is a visible decision.
 */
trait AssertsDomainDeclarations
{
    /**
     * @param  list<class-string<Domain>>  $requires
     * @param  list<string>  $exports
     */
    private function assertDeclares(Domain $domain, array $requires, array $exports): void
    {
        $this->assertNotSame('', $domain->description());
        $this->assertSame($requires, $domain->requires());
        $this->assertEqualsCanonicalizing($exports, array_map(class_basename(...), $domain->exports()->all()));
    }
}
