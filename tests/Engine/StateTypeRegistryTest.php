<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Journal;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\States\ActorState;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\StateTypeRegistry;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\BoxRootState;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Engine\Fixtures\TwoRootsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StateTypeRegistry::class)]
final class StateTypeRegistryTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_domain_with_one_root_per_actor_type_names_its_states(): void
    {
        $registry = new StateTypeRegistry(
            $this->journalOf(TestDomain::class),
            $this->app->make(ReflectorFactory::class),
        );

        $this->assertSame('boxes.root', $registry->nameOf($this->app->make(BoxRootState::class)));
    }

    public function test_only_a_state_that_says_when_it_is_done_can_finish(): void
    {
        $registry = new StateTypeRegistry(
            $this->journalOf(TestDomain::class),
            $this->app->make(ReflectorFactory::class),
        );

        $this->assertTrue($registry->canFinish('boxes.check'));
        $this->assertFalse($registry->canFinish('boxes.root'));
    }

    public function test_a_domain_with_two_roots_for_one_actor_type_is_refused(): void
    {
        $registry = new StateTypeRegistry(
            $this->journalOf(TwoRootsDomain::class),
            $this->app->make(ReflectorFactory::class),
        );

        $this->expectException(StateRefused::class);

        $registry->stateNamesListeningTo(self::class);
    }

    public function test_an_actor_of_another_type_gets_the_scripts_root_alone_and_an_agent_keeps_every_root(): void
    {
        $this->actor();

        $outside = $this->newActor();
        $agent = $this->agentOn($this->codexAccount('Roots'));

        $registry = $this->domain(StateTypeRegistry::class);
        $outsideRoots = $registry->rootsOf($outside);
        $agentRoots = $registry->rootsOf($agent);

        $this->assertSame([ScriptsRootState::class], $outsideRoots);
        $this->assertContains(AgentsRootState::class, $agentRoots);
        $this->assertContains(TasksRootState::class, $agentRoots);
        $this->assertContains(ScriptsRootState::class, $agentRoots);
    }

    public function test_a_state_that_takes_any_event_is_no_listener_of_every_event(): void
    {
        $registry = $this->domain(StateTypeRegistry::class);

        $this->assertContains(ScriptsRootState::class, $registry->anyEventClasses());
        $this->assertNotContains('scripts.root', $registry->stateNamesListeningTo(DriverRunStarted::class));
    }

    public function test_the_roots_of_a_known_agent_read_nothing_to_tell_its_actor_type(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Roots'));
        $registry = $this->domain(StateTypeRegistry::class);

        DB::enableQueryLog();

        $registry->rootsOf($agent);

        $agentReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "agents"'),
        );

        $this->assertCount(0, $agentReads);
    }

    public function test_a_state_no_domain_lists_is_refused_when_it_is_pushed(): void
    {
        $registry = new StateTypeRegistry(
            $this->journalOf(TestDomain::class),
            $this->app->make(ReflectorFactory::class),
        );

        $registry->assertListed($this->app->make(BoxRootState::class));

        $this->expectException(StateRefused::class);
        $this->expectExceptionMessage('is in no states: list of #[Registers]');

        $registry->assertListed(new class() extends ActorState {});
    }

    /**
     * The journal with this domain alone.
     *
     * @param  class-string<Domain>  $domain
     * @return Journal
     */
    private function journalOf(string $domain): Journal
    {
        $domains = new DomainRegistry(
            [$domain],
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );

        return new Journal($domains, $this->app->make(ReflectorFactory::class));
    }
}
