<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\ProjectsDomain;
use Illuminate\Filesystem\Filesystem;
use Inertia\Testing\AssertableInertia;
use Psr\Log\NullLogger;

#[PageTest(ConnectProjectSetupPage::class)]
final class ConnectProjectSetupPageTest extends EngineTestCase
{
    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->get('/setup/connect')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connect')
            ->where('header.stage', 1)
            ->where('header.stageCount', 4)
            ->where('header.skip.href', route('setups.update', ['setup' => 'welcome', 'change' => 'skip']))
            ->missing('layout.back')
            ->where('layout.options.0.href', route('setup.connect.folder'))
            ->where('layout.options.1.href', route('setup.connect.github')));
    }

    public function test_without_integrations_only_the_folder_is_offered(): void
    {
        $this->actor();

        $domains = new DomainRegistry([ProjectsDomain::class], new Filesystem(), base_path('domain/Core'), $this->app->make(ReflectorFactory::class), $this->app->make(SwitchedOffDomainReader::class), new NullLogger());

        $this->app->instance(DomainRegistry::class, $domains);

        $this->get('/setup/connect')->assertRedirect(route('setup.connect.folder'));
    }

    public function test_a_single_way_on_is_not_taken_when_coming_back_to_a_step_with_no_way_back(): void
    {
        $this->actor();

        $domains = new DomainRegistry([ProjectsDomain::class], new Filesystem(), base_path('domain/Core'), $this->app->make(ReflectorFactory::class), $this->app->make(SwitchedOffDomainReader::class), new NullLogger());

        $this->app->instance(DomainRegistry::class, $domains);

        $this->get('/setup/connect?back=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connect')
            ->has('layout.options', 1));
    }
}
