<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Console\AgentImageMaker;
use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Sessions\DriverImageResolver;
use Illuminate\Support\Facades\Artisan;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentImageMaker::class)]
final class AgentImageMakerTest extends EngineTestCase
{
    private SeenDocker $docker;

    public function test_it_makes_the_image_of_every_provider_once(): void
    {
        $providers = count($this->app->make(AccountProviderRegistry::class)->all());

        $this->assertSame(0, Artisan::call('agent-images:ready'));
        $this->assertSame(0, Artisan::call('agent-images:ready'));

        $this->assertCount($providers, $this->docker->builtImages);
    }

    public function test_the_check_names_a_missing_image_and_builds_none(): void
    {
        $this->assertSame(1, Artisan::call('agent-images:ready', ['--check' => true]));
        $this->assertSame([], $this->docker->builtImages);

        Artisan::call('agent-images:ready');

        $this->assertSame(0, Artisan::call('agent-images:ready', ['--check' => true]));
    }

    public function test_a_failed_build_keeps_the_earlier_image_of_the_same_driver_and_contract(): void
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $codex = $this->app->make(AccountProviderRegistry::class)->of('codex');
        $earlier = $this->app->make(DriverImageResolver::class)->providerImage($claude);

        $this->app->make(DriverImageResolver::class)->providerImage($codex);

        $this->renewTheBase();
        $this->docker->containerOutputs = [
            $this->app->make(ProviderImageDescriber::class)->versionOf($claude),
            $this->app->make(ProviderImageDescriber::class)->versionOf($codex),
        ];
        $this->docker->failsBuilds = true;

        $this->assertSame(0, Artisan::call('agent-images:ready'));

        $kept = $this->app->make(DriverImageResolver::class)->providerImage($claude);

        $this->assertSame($earlier->reference, $kept->reference);
        $this->assertSame(0, Artisan::call('agent-images:ready', ['--check' => true]));
    }

    public function test_a_failed_build_with_no_fitting_image_fails(): void
    {
        $this->docker->failsBuilds = true;

        $this->assertSame(AgentImageMaker::NOT_MADE, Artisan::call('agent-images:ready'));
    }

    public function test_an_earlier_image_of_another_driver_version_does_not_fit(): void
    {
        Artisan::call('agent-images:ready');

        $this->renewTheBase();
        $this->docker->output = '0.0.1';
        $this->docker->failsBuilds = true;

        $this->assertSame(AgentImageMaker::NOT_MADE, Artisan::call('agent-images:ready'));
    }

    /**
     * Has the release build on another base, so every key is new while the contract stays.
     */
    private function renewTheBase(): void
    {
        $describer = new RenewedBaseDescriber($this->app->make(ProviderImageDescriber::class));

        $this->app->instance(ProviderImageDescriber::class, $describer);
        $this->app->forgetScopedInstances();
        $this->standIn();
    }

    /**
     * Puts the seen Docker and file source in place of the real ones.
     */
    private function standIn(): void
    {
        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->standIn();
    }
}
