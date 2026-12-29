<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\DomainClassFacts;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Exceptions\CircularDomainRequirement;
use App\Engine\Domains\Exceptions\DependencyRefused;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Domain\Core\Agents\AgentsDomain;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Bus;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\BookendsDomain;
use Tests\Engine\Fixtures\BookendTool;
use Tests\Engine\Fixtures\BoxedBookendTool;
use Tests\Engine\Fixtures\BoxLabelsDomain;
use Tests\Engine\Fixtures\CircleFirstDomain;
use Tests\Engine\Fixtures\CircleSecondDomain;
use Tests\Engine\Fixtures\CircleThirdDomain;
use Tests\Engine\Fixtures\OptionalCircleFirstDomain;
use Tests\Engine\Fixtures\OptionalCircleSecondDomain;
use Tests\Engine\Fixtures\Orphaned\CollectionTool;
use Tests\Engine\Fixtures\Orphaned\OrphanedDomain;
use Tests\Engine\Fixtures\QuietDomain;
use Tests\Engine\Fixtures\SelfOptionalDomain;
use Tests\Engine\Fixtures\SelfRequiringDomain;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DomainRegistry::class)]
final class DomainRegistryTest extends EngineTestCase
{
    /**
     * A folder with no core domain in it, so a test runs only the domains it names.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_domain_runs_with_the_domain_it_requires(): void
    {
        $registry = $this->registryOf(TestDomain::class, BoxLabelsDomain::class);

        $this->assertSame([TestDomain::class, BoxLabelsDomain::class], $this->classesOf($registry));
    }

    public function test_a_domain_whose_required_domain_is_not_enabled_is_left_out(): void
    {
        $registry = $this->registryOf(BoxLabelsDomain::class);

        $this->assertSame([], $this->classesOf($registry));
    }

    public function test_domains_that_require_each_different_in_a_circle_are_refused_with_the_circle_named(): void
    {
        $registry = $this->registryOf(CircleFirstDomain::class, CircleSecondDomain::class, CircleThirdDomain::class);

        $circle = [
            CircleFirstDomain::class,
            CircleSecondDomain::class,
            CircleThirdDomain::class,
            CircleFirstDomain::class,
        ];

        $this->expectExceptionObject(CircularDomainRequirement::of($circle));

        $registry->domains();
    }

    public function test_a_circle_through_an_optional_domain_is_refused(): void
    {
        $registry = $this->registryOf(OptionalCircleFirstDomain::class, OptionalCircleSecondDomain::class);

        $circle = [
            OptionalCircleFirstDomain::class,
            OptionalCircleSecondDomain::class,
            OptionalCircleFirstDomain::class,
        ];

        $this->expectExceptionObject(CircularDomainRequirement::of($circle));

        $registry->domains();
    }

    public function test_the_journal_starts_without_a_listed_domain_whose_code_is_gone(): void
    {
        $gone = 'Domain\\Reminders\\GoneRemindersDomain';

        /**
         * @var class-string<Domain> $gone
         */
        $registry = $this->registryOf(TestDomain::class, $gone);

        $this->assertSame([TestDomain::class], $this->classesOf($registry));
    }

    public function test_a_domain_that_requires_itself_is_refused(): void
    {
        $registry = $this->registryOf(SelfRequiringDomain::class);

        $this->expectExceptionObject(CircularDomainRequirement::of([
            SelfRequiringDomain::class,
            SelfRequiringDomain::class,
        ]));

        $registry->domains();
    }

    public function test_a_domain_runs_without_its_optional_domain(): void
    {
        $this->assertSame([BookendsDomain::class], $this->classesOf($this->registryOf(BookendsDomain::class)));
    }

    public function test_a_class_that_cannot_load_counts_as_used_unless_it_misses_a_type_of_a_deleted_optional_domain(): void
    {
        $missing = 'Tests\\Engine\\Fixtures\\NoSuchTool';
        $misspelled = 'Tests\\Engine\\Fixtures\\Orphaned\\NoSuchTool';

        $this->assertFalse($this->registryOf(OrphanedDomain::class)->loads(CollectionTool::class));
        $this->assertTrue($this->registryOf(OrphanedDomain::class)->loads($misspelled));
        $this->assertTrue($this->registryOf(BookendsDomain::class)->loads($missing));
        $this->assertTrue($this->registryOf(TestDomain::class)->loads($missing));
    }

    public function test_new_registries_share_class_lookups_and_use_their_own_enabled_domains(): void
    {
        $missing = 'Tests\\Engine\\Fixtures\\MissingBookendTool';
        $lookups = 0;
        $count = static function (string $class) use (&$lookups, $missing): void {
            if ($class === $missing) {
                $lookups++;
            }
        };
        spl_autoload_register($count, prepend: true);

        try {
            $with = $this->registryOf(BookendsDomain::class, TestDomain::class);
            $this->assertTrue($with->loads($missing));
            $this->assertSame(3, $lookups);

            $again = $this->registryOf(BookendsDomain::class, TestDomain::class);
            $this->assertTrue($again->loads($missing));
            $this->assertSame(3, $lookups);
            $this->assertTrue($again->loads(BoxedBookendTool::class));

            $without = $this->registryOf(BookendsDomain::class);
            $this->assertFalse($without->loads(BoxedBookendTool::class));
        } finally {
            spl_autoload_unregister($count);
        }
    }

    public function test_a_domain_named_twice_is_refused(): void
    {
        $this->expectExceptionObject(DependencyRefused::namedTwice(TestDomain::class));

        new DependencyDeclaration(required: [TestDomain::class], optional: [TestDomain::class]);
    }

    public function test_a_domain_that_names_itself_as_optional_is_refused(): void
    {
        $this->expectExceptionObject(DependencyRefused::namesItself(SelfOptionalDomain::class));

        $this->registryOf(SelfOptionalDomain::class)->domains();
    }

    public function test_the_domains_are_made_once(): void
    {
        $registry = $this->registryOf(TestDomain::class);

        $this->assertSame($registry->domains(), $registry->domains());
    }

    /**
     * The classes of the domains the registry runs.
     *
     * @param  DomainRegistry  $registry
     * @return list<string>
     */
    private function classesOf(DomainRegistry $registry): array
    {
        return array_map(static fn (Domain $domain): string => $domain::class, $registry->domains());
    }

    public function test_a_switched_off_domain_is_left_out_with_every_domain_that_requires_it(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actor();

        $this->app->instance(DomainRegistry::class, $this->registryOf(TestDomain::class, BoxLabelsDomain::class));

        $data = UpdateDomainSwitchData::new(false);

        $key = DomainRegistry::keyOf(new TestDomain());
        $this->dispatch(new UpdateDomainSwitchCommand($key, $data));

        $registry = $this->registryOf(TestDomain::class, BoxLabelsDomain::class);

        $this->assertSame([], $this->classesOf($registry));
        $this->assertSame([TestDomain::class, BoxLabelsDomain::class], array_map(get_class(...), $registry->listed()));
    }

    public function test_a_switched_off_domain_keeps_its_tables_up_to_date(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actor();

        $this->app->instance(DomainRegistry::class, $this->registryOf(TestDomain::class, BoxLabelsDomain::class));

        $data = UpdateDomainSwitchData::new(false);

        $key = DomainRegistry::keyOf(new TestDomain());
        $this->dispatch(new UpdateDomainSwitchCommand($key, $data));

        $registry = $this->registryOf(TestDomain::class, BoxLabelsDomain::class);
        $installable = array_map(get_class(...), $registry->installable());

        $this->assertSame([TestDomain::class, BoxLabelsDomain::class], $installable);
    }

    public function test_a_domain_whose_requirement_is_not_listed_brings_no_tables(): void
    {
        $registry = $this->registryOf(BoxLabelsDomain::class);

        $this->assertSame([], $registry->installable());
    }

    public function test_a_disabled_domain_is_gone_with_every_domain_that_requires_it(): void
    {
        $domains = [TestDomain::class, BoxLabelsDomain::class, BookendsDomain::class, QuietDomain::class];
        $registry = $this->registryOf(...$domains);

        $this->assertSame([BookendsDomain::class, QuietDomain::class], $this->classesOf($registry));
        $this->assertSame([$registry->listed()[2], $registry->listed()[3]], $registry->switchableByTitle());
        $this->assertFalse($registry->loads(BookendTool::class));
        $this->assertCount(4, $registry->installable());
    }

    public function test_a_domain_that_does_not_run_disables_nothing(): void
    {
        $registry = $this->registryOf(TestDomain::class, QuietDomain::class);

        $this->assertSame([TestDomain::class], $this->classesOf($registry));
        $this->assertTrue($registry->loads(BookendTool::class));
    }

    public function test_nothing_is_disabled_while_the_routes_and_types_are_written(): void
    {
        $domains = [TestDomain::class, BookendsDomain::class, QuietDomain::class];
        $registry = new DomainRegistry(
            $domains,
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $this->app->make(ReflectorFactory::class),
            new SwitchedOffDomainReader(skipsDatabase: true),
            new NullLogger(),
        );

        $this->assertSame($domains, $this->classesOf($registry));
    }

    public function test_every_core_domain_runs_without_being_listed(): void
    {
        $registry = new DomainRegistry(
            [],
            new Filesystem(),
            base_path('domain/Core'),
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );

        $classes = array_map(get_class(...), $registry->domains());

        $this->assertContains(AgentsDomain::class, $classes);
    }

    /**
     * A registry of these domains alone.
     *
     * @param  class-string<Domain>  ...$domains
     * @return DomainRegistry
     */
    private function registryOf(string ...$domains): DomainRegistry
    {
        return new DomainRegistry(
            array_values($domains),
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
            $this->app->make(DomainClassFacts::class),
        );
    }
}
