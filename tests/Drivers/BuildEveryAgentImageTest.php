<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Jobs\BuildEveryAgentImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Queue as QueueFake;

#[Tests(BuildEveryAgentImage::class)]
final class BuildEveryAgentImageTest extends EngineTestCase
{
    public function test_the_job_builds_the_agent_image_of_every_provider(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenDownloads());

        $this->app->call($this->app->make(BuildEveryAgentImage::class)->handle(...));

        $providers = $this->app->make(AccountProviderRegistry::class)->all();

        $this->assertSame(
            array_map(static fn ($provider): string => "journal-agent-{$provider->key()}", $providers),
            array_map(static fn ($image): string => $image->name(), $docker->builtImages),
        );
    }

    public function test_the_job_runs_once_and_outlasts_the_queue_workers_time_limit(): void
    {
        $job = new BuildEveryAgentImage();

        $this->assertSame(1, $job->tries);
        $this->assertSame(1800, $job->timeout);
    }

    public function test_the_artisan_command_queues_the_job(): void
    {
        QueueFake::fake();

        $this->artisan('agent-images:build')->assertSuccessful();

        QueueFake::assertPushed(BuildEveryAgentImage::class);
    }
}
