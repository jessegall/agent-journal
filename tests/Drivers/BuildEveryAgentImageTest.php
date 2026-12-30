<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Jobs\BuildEveryAgentImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\Models\DriverImage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsWhileDockerIsAway;

#[TestSubject(BuildEveryAgentImage::class)]
final class BuildEveryAgentImageTest extends EngineTestCase
{
    use RunsWhileDockerIsAway;

    public function test_the_job_builds_the_agent_image_of_every_provider(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->app->call($this->app->make(BuildEveryAgentImage::class)->handle(...));

        $providers = $this->app->make(AccountProviderRegistry::class)->all();

        $this->assertCount(count($providers), $docker->builtImages);
        $this->assertCount(count($providers), DriverImage::query()->get());

    }

    public function test_a_start_with_the_images_there_writes_and_builds_nothing_and_builds_one_that_went(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->app->call($this->app->make(BuildEveryAgentImage::class)->handle(...));

        $built = count($docker->builtImages);
        $writes = [];

        DB::listen(static function (QueryExecuted $query) use (&$writes): void {
            if (preg_match('/^(insert|update|delete)/i', $query->sql) === 1) {
                $writes[] = $query->sql;
            }
        });

        $this->app->call($this->app->make(BuildEveryAgentImage::class)->handle(...));

        $this->assertSame([], $writes);
        $this->assertCount($built, $docker->builtImages);

        $docker->heldImages = [];

        $this->app->call($this->app->make(BuildEveryAgentImage::class)->handle(...));

        $this->assertCount($built * 2, $docker->builtImages);
    }

    public function test_the_job_waits_while_nothing_answers_at_docker_and_then_builds(): void
    {
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $waiting = $this->leftInLineBy(new BuildEveryAgentImage());
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $this->app->make(Dispatcher::class)->dispatchNow($waiting);

        $this->assertCount(count($this->app->make(AccountProviderRegistry::class)->all()), $docker->builtImages);
    }

    public function test_the_job_outlasts_the_queue_workers_time_limit_and_starts_again_only_when_a_restart_cut_it_off(): void
    {
        $job = new BuildEveryAgentImage();

        $this->assertSame(3, $job->tries);
        $this->assertSame(1, $job->maxExceptions);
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
