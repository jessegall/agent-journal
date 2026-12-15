<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\StateTypeRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\States\ScriptsRootState;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\BoxRootState;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Engine\Fixtures\TwoRootsDomain;

#[EngineTest(StateTypeRegistry::class)]
final class StateTypeRegistryTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_domain_with_one_root_per_actor_type_names_its_states(): void
    {
        $registry = new StateTypeRegistry(new DomainRegistry([TestDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class), $this->app->make(SwitchedOffDomainReader::class), new NullLogger()));

        $this->assertSame('boxes.root', $registry->nameOf($this->app->make(BoxRootState::class)));
    }

    public function test_a_domain_with_two_roots_for_one_actor_type_is_refused(): void
    {
        $registry = new StateTypeRegistry(new DomainRegistry([TwoRootsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class), $this->app->make(SwitchedOffDomainReader::class), new NullLogger()));

        $this->expectException(StateRefused::class);

        $registry->stateNamesListeningTo(self::class);
    }

    public function test_an_actor_of_another_type_gets_the_scripts_root_alone_and_an_agent_keeps_every_root(): void
    {
        $this->actor();

        $actors = $this->domain(ActorsApi::class);
        $outside = $actors->create();
        $agent = $this->agentOn($this->codexAccount('Roots'));

        $registry = $this->domain(StateTypeRegistry::class);
        $outsideRoots = $registry->rootsOf($actors->findOrFail($outside->id));
        $agentRoots = $registry->rootsOf($actors->findOrFail($agent->actorId));

        $this->assertSame([ScriptsRootState::class], $outsideRoots);
        $this->assertContains(AgentsRootState::class, $agentRoots);
        $this->assertContains(TasksRootState::class, $agentRoots);
        $this->assertContains(ScriptsRootState::class, $agentRoots);
    }
}
