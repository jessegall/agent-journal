<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Exceptions\CircularDomainRequirement;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsDomain;
use Illuminate\Filesystem\Filesystem;
use Tests\Engine\Fixtures\BoxLabelsDomain;
use Tests\Engine\Fixtures\CircleFirstDomain;
use Tests\Engine\Fixtures\CircleSecondDomain;
use Tests\Engine\Fixtures\CircleThirdDomain;
use Tests\Engine\Fixtures\SelfRequiringDomain;
use Tests\Engine\Fixtures\TestDomain;

#[EngineTest(DomainRegistry::class)]
final class DomainRegistryTest extends EngineTestCase
{
    /**
     * A folder with no core domain in it, so a test runs only the domains it names.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_domain_runs_with_the_domain_it_requires(): void
    {
        $registry = new DomainRegistry([TestDomain::class, BoxLabelsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));

        $this->assertSame([TestDomain::class, BoxLabelsDomain::class], $this->classesOf($registry));
    }

    public function test_a_domain_whose_required_domain_is_not_enabled_is_left_out(): void
    {
        $registry = new DomainRegistry([BoxLabelsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));

        $this->assertSame([], $this->classesOf($registry));
    }

    public function test_domains_that_require_each_different_in_a_circle_are_refused_with_the_circle_named(): void
    {
        $registry = new DomainRegistry([CircleFirstDomain::class, CircleSecondDomain::class, CircleThirdDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));
        $circle = [CircleFirstDomain::class, CircleSecondDomain::class, CircleThirdDomain::class, CircleFirstDomain::class];

        $this->expectExceptionObject(CircularDomainRequirement::of($circle));

        $registry->domains();
    }

    public function test_a_domain_that_requires_itself_is_refused(): void
    {
        $registry = new DomainRegistry([SelfRequiringDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));

        $this->expectExceptionObject(CircularDomainRequirement::of([SelfRequiringDomain::class, SelfRequiringDomain::class]));

        $registry->domains();
    }

    public function test_only_the_domains_that_offer_a_contract_are_given(): void
    {
        $registry = new DomainRegistry([TestDomain::class, BoxLabelsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));

        $providers = $registry->providing(ActorNameSourceProvider::class);

        $this->assertSame([BoxLabelsDomain::class], array_map(get_class(...), $providers));
    }

    public function test_a_domain_left_out_takes_what_it_offers_along(): void
    {
        $registry = new DomainRegistry([BoxLabelsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));

        $this->assertSame([], $registry->providing(ActorNameSourceProvider::class));
    }

    public function test_the_domains_are_made_once(): void
    {
        $registry = new DomainRegistry([TestDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class));

        $this->assertSame($registry->domains(), $registry->domains());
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
        $registry = new DomainRegistry([], new Filesystem(), base_path('domain/Core'), $this->app->make(ReflectorFactory::class));

        $classes = array_map(get_class(...), $registry->domains());

        $this->assertContains(ActorsDomain::class, $classes);
    }
}
