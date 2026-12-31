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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectProjectSetupPage::class)]
final class ConnectProjectSetupPageTest extends EngineTestCase
{
    public function test_without_integrations_the_only_way_left_is_a_new_project(): void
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
            ->where('layout.title', __('projects.pages.setups.connect.title'))
            ->has('layout.options', 1)
            ->where('layout.options.0.choice', 'new')
            ->where('createHref', route('projects.new.store'))
            ->where('createdStep.href', route('setup.accounts'))
            ->where('emptyProjectName', __('projects.setup.new_project_name')));
    }
}
