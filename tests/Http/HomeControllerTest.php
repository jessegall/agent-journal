<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Controllers\HomeController;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(HomeController::class)]
final class HomeControllerTest extends EngineTestCase
{
    public function test_home_opens_the_first_page_of_the_side_navigation(): void
    {
        $this->actor();

        $this->get('/')->assertRedirect(route('chats.index', absolute: false));
    }

    public function test_home_opens_the_settings_when_no_domain_has_a_page(): void
    {
        $this->actor();
        $this->runOnly([]);

        $this->get('/')->assertRedirect(route('settings', absolute: false));
    }

    public function test_a_page_without_a_route_is_passed_over(): void
    {
        $this->actor();
        $this->runOnly([TestDomain::class]);

        $this->get('/')->assertRedirect(route('settings', absolute: false));
    }

    /**
     * Has the journal run no domain but these.
     *
     * @param  list<class-string>  $classes
     */
    private function runOnly(array $classes): void
    {
        $coreFolder = base_path('tests/Engine/Fixtures/NoCoreDomains');

        $reflectors = $this->app->make(ReflectorFactory::class);

        $this->restartDomains();

        $this->app->instance(DomainRegistry::class, new DomainRegistry(
            $classes,
            new Filesystem(),
            $coreFolder,
            $reflectors,
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        ));
    }
}
