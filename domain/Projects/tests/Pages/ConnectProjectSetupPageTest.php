<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Domain\Projects\Http\Pages\Setups\ConnectProjectSetupPage;
use Domain\Projects\ProjectsDomain;
use Illuminate\Filesystem\Filesystem;
use Inertia\Testing\AssertableInertia;
use Psr\Log\NullLogger;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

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
            ->where('header.skip.href', route('setups.update', [
                'setup' => 'welcome',
                'change' => 'skip',
            ]))
            ->missing('layout.back')
            ->where('layout.options.0.href', route('setup.connect.folder'))
            ->where('layout.options.1.href', route('setup.connect.new'))
            ->where('layout.options.2.href', route('setup.connect.github')));
    }

    public function test_without_integrations_the_folder_and_a_new_project_are_offered(): void
    {
        $this->actor();

        $domains = new DomainRegistry(
            [ProjectsDomain::class],
            new Filesystem(),
            base_path('domain/Core'),
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );

        $this->restartDomains();

        $this->app->instance(DomainRegistry::class, $domains);

        $this->get('/setup/connect')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Connect')
            ->has('layout.options', 2)
            ->where('layout.options.0.href', route('setup.connect.folder'))
            ->where('layout.options.1.href', route('setup.connect.new')));
    }
}
