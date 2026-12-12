<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\States\Exceptions\StateRefused;
use App\Engine\States\StateTypeRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Filesystem\Filesystem;
use Tests\Engine\Fixtures\BoxRootState;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Engine\Fixtures\TwoRootsDomain;

#[EngineTest(StateTypeRegistry::class)]
final class StateTypeRegistryTest extends EngineTestCase
{
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_domain_with_one_root_per_actor_type_names_its_states(): void
    {
        $registry = new StateTypeRegistry(new DomainRegistry([TestDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class)));

        $this->assertSame('boxes.root', $registry->nameOf($this->app->make(BoxRootState::class)));
    }

    public function test_a_domain_with_two_roots_for_one_actor_type_is_refused(): void
    {
        $registry = new StateTypeRegistry(new DomainRegistry([TwoRootsDomain::class], new Filesystem(), self::NO_CORE_DOMAINS, $this->app->make(ReflectorFactory::class)));

        $this->expectException(StateRefused::class);

        $registry->stateNamesListeningTo(self::class);
    }
}
