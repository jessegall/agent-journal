<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Exceptions\CircularDomainRequirement;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsDomain;
use EngineTests\Fixtures\CircleFirstDomain;
use EngineTests\Fixtures\CircleSecondDomain;
use EngineTests\Fixtures\CircleThirdDomain;
use EngineTests\Fixtures\SelfRequiringDomain;
use EngineTests\Fixtures\ShelfLabelsDomain;
use EngineTests\Fixtures\TestDomain;
use Illuminate\Filesystem\Filesystem;

#[EngineTest(DomainRegistry::class)]
final class DomainRegistryTest extends EngineTestCase
{
    /**
     * A folder with no core domain in it, so a test runs only the domains it names.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_domain_runs_with_the_domain_it_requires(): void
    {
        $registry = new DomainRegistry([TestDomain::class, ShelfLabelsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS);

        $this->assertSame([TestDomain::class, ShelfLabelsDomain::class], $this->classesOf($registry));
    }

    public function test_a_domain_whose_required_domain_is_not_enabled_is_left_out(): void
    {
        $registry = new DomainRegistry([ShelfLabelsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS);

        $this->assertSame([], $this->classesOf($registry));
    }

    public function test_domains_that_require_each_different_in_a_circle_are_refused_with_the_circle_named(): void
    {
        $registry = new DomainRegistry([CircleFirstDomain::class, CircleSecondDomain::class, CircleThirdDomain::class], new Filesystem(), self::NO_CORE_DOMAINS);
        $circle = [CircleFirstDomain::class, CircleSecondDomain::class, CircleThirdDomain::class, CircleFirstDomain::class];

        $this->expectExceptionObject(CircularDomainRequirement::of($circle));

        $registry->domains();
    }

    public function test_a_domain_that_requires_itself_is_refused(): void
    {
        $registry = new DomainRegistry([SelfRequiringDomain::class], new Filesystem(), self::NO_CORE_DOMAINS);

        $this->expectExceptionObject(CircularDomainRequirement::of([SelfRequiringDomain::class, SelfRequiringDomain::class]));

        $registry->domains();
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

    public function test_every_core_domain_runs_without_being_listed(): void
    {
        $registry = new DomainRegistry([], new Filesystem(), base_path('domain/Core'));

        $classes = array_map(get_class(...), $registry->domains());

        $this->assertContains(ActorsDomain::class, $classes);
    }
}
