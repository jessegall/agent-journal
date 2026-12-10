<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Domains;

use App\Bus\Exceptions\InvalidListener;
use App\Bus\ListenerOwnership;
use App\Domains\DomainRegistry;
use App\States\Declarations\BehaviourTypeRegistry;
use App\States\Declarations\StateMethodRegistry;
use App\States\StateCatalog\StateTypeRegistry;
use App\States\StateListenerDeclarationCollector;
use App\States\StateLoading\RegisteredStateType;
use App\Support\Files\Contracts\FileService;
use App\Support\Reflection\CatalogueReflectorFactory;
use Domain\Plans\PlansDomain;
use Tests\Fixtures\Hooks\Declarations\OwnerlessState;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase;

/**
 * The declarations read at boot refuse a state event listener that no domain and not Core owns, naming it, as they
 * refuse a wrong name, parameter, return or marker (StateMethodsTest).
 */
final class StateListenerOwnerTest extends TestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    public function test_a_state_listener_outside_every_domain_is_refused_naming_it(): void
    {
        $types = new StateTypeRegistry();
        $types->register(RegisteredStateType::named('fixture.ownerless', OwnerlessState::class));
        $ownership = new ListenerOwnership($this->app->make(DomainRegistry::class), [], new CatalogueReflectorFactory(), app_path());

        $this->expectException(InvalidListener::class);
        $this->expectExceptionMessage(OwnerlessState::class.'@onPlanProgressChanged');

        $reflectors = new CatalogueReflectorFactory();
        $behaviours = new BehaviourTypeRegistry($reflectors, $this->app->make(FileService::class));
        new StateListenerDeclarationCollector($ownership, $reflectors, $behaviours)->declarations($types, new StateMethodRegistry());
    }
}
