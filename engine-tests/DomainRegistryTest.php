<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use EngineTests\Fixtures\ShelfLabelsDomain;
use EngineTests\Fixtures\TestDomain;

#[EngineTest(DomainRegistry::class)]
final class DomainRegistryTest extends EngineTestCase
{
    public function test_a_domain_runs_with_the_domain_it_requires(): void
    {
        $registry = new DomainRegistry([TestDomain::class, ShelfLabelsDomain::class]);

        $this->assertSame([TestDomain::class, ShelfLabelsDomain::class], $this->classesOf($registry));
    }

    public function test_a_domain_whose_required_domain_is_not_enabled_is_left_out(): void
    {
        $registry = new DomainRegistry([ShelfLabelsDomain::class]);

        $this->assertSame([], $this->classesOf($registry));
    }

    /**
     * The classes of the domains the registry runs.
     *
     * @return list<string>
     */
    private function classesOf(DomainRegistry $registry): array
    {
        return array_map(static fn (Domain $domain): string => $domain::class, $registry->domains());
    }
}
