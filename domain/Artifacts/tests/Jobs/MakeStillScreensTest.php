<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Illuminate\Bus\UniqueLock;
use Illuminate\Contracts\Cache\Repository;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\Mount;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Jobs\ResumeStillScreens;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MakeStillScreens::class)]
final class MakeStillScreensTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    public function test_a_publish_starts_one_container_without_a_network_on_the_line_of_long_jobs(): void
    {
        $queued = Queue::fake();
        [$agent, $id] = $this->agentWithArtifact();

        $this->publishScreens($agent, $id, 0, ['home', 'about']);

        $queued->assertPushed(
            MakeStillScreens::class,
            static fn (MakeStillScreens $job): bool => $job->connection === 'long' && $job->queue === 'screens',
        );

        $queued->assertPushedTimes(MakeStillScreens::class, 1);

        $this->app->call([new MakeStillScreens($agent->actorId()), 'handle']);

        $this->assertCount(1, $this->containers);

        $start = $this->containers[0]->start;

        $this->assertTrue($start->isOffline);
        $this->assertTrue($start->isIsolated);
        $this->assertSame([ScreenState::Shown], $this->states());
    }

    public function test_more_than_ten_screens_take_a_second_container(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $names = array_map(static fn (int $at): string => 's'.$at, range(1, 12));

        $this->publishScreens($agent, $id, 0, $names);

        $this->assertCount(2, $this->containers);
        $this->assertSame([ScreenState::Shown], $this->states());
    }

    public function test_a_publish_while_screens_wait_asks_nothing_more_and_replaces_them(): void
    {
        $queued = Queue::fake();
        [$agent, $id] = $this->agentWithArtifact();

        $this->publishScreens($agent, $id, 0, ['home']);
        $this->publishScreens($agent, $id, 1, ['home'], 'Deliveries');

        $queued->assertPushedTimes(MakeStillScreens::class, 1);
        $this->assertSame([ScreenState::Unmade, ScreenState::Waiting], $this->states());
    }

    public function test_one_job_of_an_agent_waits_however_often_it_is_asked(): void
    {
        $queued = Queue::fake();
        [$agent, $id] = $this->agentWithArtifact();
        $secondId = $this->artifactOf($agent)->id;

        $this->publishScreens($agent, $id, 0, ['home']);
        $this->publishScreens($agent, $secondId, 0, ['home']);

        $queued->assertPushedTimes(MakeStillScreens::class, 1);
    }

    public function test_the_worker_for_long_jobs_takes_screens_last_in_compose_and_in_the_chart(): void
    {
        $compose = File::get(base_path('compose.yaml'));
        $chart = File::get(base_path('installer/helm/journal/templates/_helpers.tpl'));

        $this->assertStringContainsString('"long", "--queue=long,screens"', $compose);
        $this->assertStringContainsString('list "--queue=long,screens"', $chart);
    }

    public function test_two_agents_each_get_their_own_job(): void
    {
        $queued = Queue::fake();
        [$first, $firstId] = $this->agentWithArtifact();
        $second = $this->agentActor();
        $secondId = $this->artifactOf($second)->id;

        $this->publishScreens($first, $firstId, 0, ['home']);
        $this->publishScreens($second, $secondId, 0, ['home']);

        $queued->assertPushedTimes(MakeStillScreens::class, 2);
    }

    public function test_screens_of_a_lost_worker_wait_again_and_are_asked_again(): void
    {
        $queued = Queue::fake();
        [$agent, $id] = $this->agentWithArtifact();

        $this->publishScreens($agent, $id, 0, ['home']);

        ArtifactScreen::claim($agent->actorId(), '01aaaaaaaaaaaaaaaaaaaaaaaa', 10);

        new UniqueLock($this->app->make(Repository::class))->release(new MakeStillScreens($agent->actorId()));

        $this->travel(4)->minutes();

        $this->app->call([new ResumeStillScreens(), 'handle']);
        $this->app->call([new ResumeStillScreens(), 'handle']);

        $this->assertSame([ScreenState::Waiting], $this->states());
        $queued->assertPushedTimes(MakeStillScreens::class, 2);
    }

    public function test_a_screen_the_writer_refuses_is_remembered_and_starts_no_second_container(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $deep = str_repeat('<div>', 201);

        $this->publishScreens($agent, $id, 0, ['home'], $deep);
        $this->publishScreens($agent, $id, 1, ['home'], $deep);

        $this->assertCount(1, $this->containers);
        $this->assertSame([ScreenState::NotShown], $this->states());
        $this->assertSame('too_deep', ArtifactScreen::query()->orderByDesc('id')->firstOrFail()->reason->get());
    }

    public function test_a_writer_that_changes_while_it_writes_leaves_the_screen_of_the_old_number(): void
    {
        $root = sys_get_temp_dir().'/still-writer-'.bin2hex(random_bytes(6));

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($root));

        File::ensureDirectoryExists($root.'/src/Still');
        File::ensureDirectoryExists($root.'/resources/still');
        File::put($root.'/still.Dockerfile', 'before');

        $this->app->bind(StillRules::class, static fn (): StillRules => new StillRules(new Filesystem(), $root));

        $before = $this->app->make(StillRules::class)->number();

        $this->fakeStillContainer();

        $this->spoil = static fn () => File::put($root.'/still.Dockerfile', 'after');

        [$agent, $id] = $this->agentWithArtifact();

        $this->publishScreens($agent, $id, 0, ['home']);

        $this->assertSame($before, ArtifactScreen::query()->firstOrFail()->rules->get());
        $this->assertNotSame($before, $this->app->make(StillRules::class)->number());
    }

    public function test_a_container_that_fails_is_not_remembered(): void
    {
        $this->fakeStillContainer();

        $this->exitCode = 1;

        [$agent, $id] = $this->agentWithArtifact();

        $this->publishScreens($agent, $id, 0, ['home']);
        $this->publishScreens($agent, $id, 1, ['home']);

        $this->assertCount(2, $this->containers);
        $this->assertSame([ScreenState::NotShown], $this->states());
    }

    public function test_the_folder_of_a_run_is_gone_and_only_its_out_folder_was_writable(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->publishScreens($agent, $id, 0, ['home']);

        $work = config('filesystems.disks.artifact-work.root');

        $writable = array_values(array_filter(
            $this->containers[0]->start->mounts,
            static fn (Mount $mount): bool => ! $mount->isReadOnly,
        ));

        $this->assertSame([], glob($work.'/*'));
        $this->assertSame(['/out'], array_map(static fn (Mount $mount): string => $mount->target, $writable));
    }

    /**
     * @return array{Actor, string}
     */
    private function agentWithArtifact(): array
    {
        $agent = $this->agentActor();

        return [$agent, $this->artifactOf($agent)->id];
    }

    /**
     * @param  Actor  $agent
     * @param  string  $id
     * @param  int  $basedOn
     * @param  list<string>  $names
     * @param  string  $body
     * @return void
     */
    private function publishScreens(Actor $agent, string $id, int $basedOn, array $names, string $body = '<h1>Orders</h1>'): void
    {
        $screens = array_map(static fn (string $name): array => [
            'path' => "screens/{$name}.html",
            'text' => $body.'<p>'.$name.'</p>',
        ], $names);

        $this->publish($agent, $id, $basedOn, [$this->index(...$names), ...$screens]);
    }

    /**
     * The states of all screens, each once after the one before it.
     *
     * @return list<ScreenState>
     */
    private function states(): array
    {
        return ArtifactScreen::query()->orderBy('id')->get()->pluck('state')->unique()->values()->all();
    }
}
