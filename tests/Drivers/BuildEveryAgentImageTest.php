<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Jobs\BuildEveryAgentImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Sessions\Models\ProgramImage;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades;

#[Tests(BuildEveryAgentImage::class)]
final class BuildEveryAgentImageTest extends EngineTestCase
{
    public function test_the_job_builds_the_agent_image_of_every_provider(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->app->call($this->app->make(BuildEveryAgentImage::class)->handle(...));

        $providers = $this->app->make(AccountProviderRegistry::class)->all();

        $this->assertCount(count($providers), $docker->builtImages);
        $this->assertCount(count($providers), ProgramImage::query()->get());

    }

    public function test_the_job_runs_once_and_outlasts_the_queue_workers_time_limit(): void
    {
        $job = new BuildEveryAgentImage();

        $this->assertSame(1, $job->tries);
        $this->assertSame(1800, $job->timeout);
    }

    public function test_the_artisan_command_queues_the_job_for_the_image_workers(): void
    {
        Facades\Queue::fake();

        $this->assertSame(0, Facades\Artisan::call('agent-images:build'));

        Facades\Queue::assertPushedOn('images', BuildEveryAgentImage::class, $this->isOnImageConnection(...));
    }

    /**
     * Whether the job names the connection of the image workers.
     */
    private function isOnImageConnection(BuildEveryAgentImage $job): bool
    {
        return $job->connection === 'images';
    }
}
