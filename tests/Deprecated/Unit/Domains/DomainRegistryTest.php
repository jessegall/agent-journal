<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Domains;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Domains\Exceptions\DomainCycle;
use App\Deprecated\Domains\Exceptions\DomainListedTwice;
use App\Deprecated\Domains\Exceptions\DomainNotFound;
use App\Deprecated\Domains\Exceptions\DomainRequiresItself;
use App\Deprecated\Domains\Exceptions\NotADomain;
use App\Deprecated\Domains\Exceptions\RequiredDomainMissing;
use App\Deprecated\Domains\Exceptions\RequiredDomainTwice;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Domains\ClassRequiring\ClassRequiringDomain;
use Tests\Fixtures\Domains\DoubleRequiring\DoubleRequiringDomain;
use Tests\Fixtures\Domains\Optional\OptionalConsumer\OptionalConsumerDomain;
use Tests\Fixtures\Domains\Optional\OptionalDependency\OptionalDependencyDomain;
use Tests\Fixtures\Domains\Optional\Twice\TwiceDomain;
use Tests\Fixtures\Domains\OptionalChain\OptionalChainEnd\OptionalChainEndDomain;
use Tests\Fixtures\Domains\OptionalChain\OptionalChainMiddle\OptionalChainMiddleDomain;
use Tests\Fixtures\Domains\OptionalChain\OptionalChainStart\OptionalChainStartDomain;
use Tests\Fixtures\Domains\OptionalCycle\OptionalCycleEnd\OptionalCycleEndDomain;
use Tests\Fixtures\Domains\OptionalCycle\OptionalCycleStart\OptionalCycleStartDomain;
use Tests\Fixtures\Domains\Plans\PlansDomain;
use Tests\Fixtures\Domains\Reports\ReportsDomain;
use Tests\Fixtures\Domains\SelfRequiring\SelfRequiringDomain;
use Tests\Fixtures\Domains\Tasks\TaskList;
use Tests\Fixtures\Domains\Tasks\TasksDomain;
use Tests\Fixtures\Domains\ThreeCycle\ThreeCycleEnd\ThreeCycleEndDomain;
use Tests\Fixtures\Domains\ThreeCycle\ThreeCycleMiddle\ThreeCycleMiddleDomain;
use Tests\Fixtures\Domains\ThreeCycle\ThreeCycleStart\ThreeCycleStartDomain;
use Tests\Fixtures\Domains\TwoCycle\TwoCycleEnd\TwoCycleEndDomain;
use Tests\Fixtures\Domains\TwoCycle\TwoCycleStart\TwoCycleStartDomain;

final class DomainRegistryTest extends TestCase
{
    public function test_a_valid_list_replies_for_each_domain(): void
    {
        $registry = DomainRegistry::from([TasksDomain::class, PlansDomain::class]);

        $plans = $registry->get('Plans');

        $this->assertSame('Plans', $plans->name);
        $this->assertSame('Tests\Fixtures\Domains\Plans', $plans->namespace);
        $this->assertStringEndsWith('/tests/Deprecated/Fixtures/Domains/Plans', $plans->folder);
        $this->assertSame([TasksDomain::class], $plans->requires);
        $this->assertSame(['Tasks', 'Plans'], array_map(fn ($entry) => $entry->name, $registry->all()));
    }

    public function test_an_empty_list_builds_an_empty_registry(): void
    {
        $registry = DomainRegistry::from([]);

        $this->assertSame([], $registry->all());
        $this->assertFalse($registry->has('Tasks'));
    }

    public function test_it_knows_which_domains_it_has(): void
    {
        $registry = DomainRegistry::from([TasksDomain::class]);

        $this->assertTrue($registry->has('Tasks'));
        $this->assertFalse($registry->has('Plans'));
    }

    public function test_listener_folders_point_inside_each_domain(): void
    {
        $registry = DomainRegistry::from([TasksDomain::class, PlansDomain::class]);

        [$tasksFolder, $plansFolder] = $registry->listenerFolders();

        $this->assertStringEndsWith('/tests/Deprecated/Fixtures/Domains/Tasks/Listeners', $tasksFolder);
        $this->assertStringEndsWith('/tests/Deprecated/Fixtures/Domains/Plans/Listeners', $plansFolder);
    }

    public function test_an_unknown_domain_is_refused(): void
    {
        $this->expectExceptionObject(DomainNotFound::for('Chat'));

        DomainRegistry::from([TasksDomain::class])->get('Chat');
    }

    public function test_a_class_that_does_not_exist_is_not_a_domain(): void
    {
        $this->expectExceptionObject(NotADomain::for('Tests\Fixtures\Domains\Missing\MissingDomain'));

        DomainRegistry::from(['Tests\Fixtures\Domains\Missing\MissingDomain']);
    }

    public function test_a_class_that_is_no_domain_is_refused(): void
    {
        $this->expectExceptionObject(NotADomain::for(TaskList::class));

        DomainRegistry::from([TaskList::class]);
    }

    public function test_a_domain_listed_twice_is_refused(): void
    {
        $this->expectExceptionObject(DomainListedTwice::for('Tasks'));

        DomainRegistry::from([TasksDomain::class, TasksDomain::class]);
    }

    public function test_a_domain_that_requires_itself_is_refused(): void
    {
        $this->expectExceptionObject(DomainRequiresItself::for('SelfRequiring'));

        DomainRegistry::from([SelfRequiringDomain::class]);
    }

    public function test_a_domain_that_requires_a_domain_twice_is_refused(): void
    {
        $this->expectExceptionObject(RequiredDomainTwice::for('DoubleRequiring', 'Tasks'));

        DomainRegistry::from([TasksDomain::class, DoubleRequiringDomain::class]);
    }

    public function test_a_required_class_that_is_no_domain_is_refused(): void
    {
        $this->expectExceptionObject(NotADomain::for(TaskList::class));

        DomainRegistry::from([ClassRequiringDomain::class]);
    }

    public function test_a_required_domain_missing_from_the_list_is_refused(): void
    {
        $this->expectExceptionObject(RequiredDomainMissing::for('Plans', 'Tasks'));

        DomainRegistry::from([PlansDomain::class]);
    }

    public function test_a_cycle_of_two_domains_is_refused_with_its_path(): void
    {
        $this->expectExceptionObject(DomainCycle::for(['TwoCycleStart', 'TwoCycleEnd', 'TwoCycleStart']));

        DomainRegistry::from([TwoCycleStartDomain::class, TwoCycleEndDomain::class]);
    }

    public function test_a_cycle_of_three_domains_is_refused_with_its_path(): void
    {
        $this->expectExceptionObject(DomainCycle::for(['ThreeCycleStart', 'ThreeCycleMiddle', 'ThreeCycleEnd', 'ThreeCycleStart']));

        DomainRegistry::from([ThreeCycleStartDomain::class, ThreeCycleMiddleDomain::class, ThreeCycleEndDomain::class]);
    }

    public function test_a_list_without_a_cycle_still_builds(): void
    {
        $registry = DomainRegistry::from([TasksDomain::class, PlansDomain::class, ReportsDomain::class]);

        $this->assertCount(3, $registry->all());
    }

    public function test_a_domain_builds_without_the_domain_it_optionally_requires(): void
    {
        $registry = DomainRegistry::from([OptionalConsumerDomain::class]);

        $this->assertSame([OptionalDependencyDomain::class], $registry->get('OptionalConsumer')->optionalRequires);
        $this->assertFalse($registry->has('OptionalDependency'));
    }

    public function test_a_domain_builds_beside_the_domain_it_optionally_requires(): void
    {
        $registry = DomainRegistry::from([OptionalConsumerDomain::class, OptionalDependencyDomain::class]);

        $this->assertContains(OptionalDependencyDomain::class, $registry->get('OptionalConsumer')->optionalRequires);
    }

    public function test_a_domain_both_required_and_optionally_required_is_refused(): void
    {
        $this->expectExceptionObject(RequiredDomainTwice::for('Twice', 'OptionalDependency'));

        DomainRegistry::from([TwiceDomain::class, OptionalDependencyDomain::class]);
    }

    public function test_a_cycle_through_an_optional_requirement_is_refused(): void
    {
        $this->expectExceptionObject(DomainCycle::for(['OptionalCycleStart', 'OptionalCycleEnd', 'OptionalCycleStart']));

        DomainRegistry::from([OptionalCycleStartDomain::class, OptionalCycleEndDomain::class]);
    }

    public function test_a_longer_cycle_through_an_optional_requirement_is_refused(): void
    {
        $this->expectExceptionObject(DomainCycle::for(['OptionalChainStart', 'OptionalChainMiddle', 'OptionalChainEnd', 'OptionalChainStart']));

        DomainRegistry::from([OptionalChainStartDomain::class, OptionalChainMiddleDomain::class, OptionalChainEndDomain::class]);
    }

    public function test_an_optional_requirement_that_is_not_installed_breaks_no_cycle_validation(): void
    {
        $registry = DomainRegistry::from([OptionalCycleStartDomain::class]);

        $this->assertTrue($registry->has('OptionalCycleStart'));
    }
}
