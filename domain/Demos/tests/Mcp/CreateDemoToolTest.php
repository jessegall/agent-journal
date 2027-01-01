<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Jobs\InstallDemoRuntime;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Demos\Mcp\Tools\CreateDemoTool;
use Domain\Demos\Models\Demo;
use Domain\Demos\Tests\Support\FakesDemoMachine;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Enums\CommitExportOutcome;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDemoTool::class)]
final class CreateDemoToolTest extends EngineTestCase
{
    use FakesDemoMachine;
    use SeedsDockerWriters;

    private const string COMMIT = 'b814c9e762952cfaab98b42da057897833155276';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

    public function test_a_commit_becomes_one_starting_demo_however_often_it_is_asked(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->create($agent, $projectId)->assertHasNoErrors()->assertSee('/demos/weekend-shop/open');
        $this->create($agent, $projectId)->assertHasNoErrors();

        $demo = Demo::query()->sole();

        $this->assertSame([DemoState::Starting, 1], [$demo->state, $demo->run_number]);
        Bus::assertDispatchedTimes(StartDemoRun::class, 1);
    }

    public function test_a_commit_the_project_does_not_hold_is_refused(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->commitOutcome = CommitExportOutcome::MissingCommit;

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.missing_commit_next')]);

        $this->assertSame(0, Demo::query()->count());
    }

    public function test_a_link_in_the_commit_is_refused(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->commitOutcome = CommitExportOutcome::UnsafePath;

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.unsafe_path', ['path' => 'link'])]);
    }

    public function test_a_line_the_dockerfile_may_not_have_is_named(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->commitFiles['Dockerfile'] = "# syntax=docker/dockerfile:1\n";

        $reason = __('demos.refusals.dockerfile', [
            'line' => 1,
            'reason' => __('demos.dockerfile.directive'),
        ]);

        $this->create($agent, $projectId)->assertHasErrors([$reason]);
    }

    public function test_a_missing_image_is_refused_and_fetched_for_the_next_try(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->hasImage = false;

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.image_unavailable')]);

        Bus::assertDispatched(InstallDemoRuntime::class);
    }

    public function test_a_machine_that_ignores_the_process_limit_is_refused(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->limits = "50000 100000\n536870912\nmax\n0\n";

        $limit = ['limit' => __('demos.limits.processes')];

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.missing_limit', $limit)]);
    }

    public function test_an_agent_without_a_folder_of_the_project_is_refused(): void
    {
        [, $projectId] = $this->writer();

        $this->create($this->agentActor(), $projectId)->assertHasErrors([__('demos.refusals.no_file_access')]);
    }

    public function test_a_project_with_docker_off_is_refused(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->dispatch(new ChangeProjectDockerCommand($projectId, ChangeProjectDockerData::new(DockerAction::Disable)));

        $this->create($agent, $projectId)->assertHasErrors(['docker_disabled']);
    }

    public function test_a_refused_commit_leaves_no_copy(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->commitFiles['Dockerfile'] = str_repeat('#', 64 * 1024 + 1);

        $refusal = __('demos.refusals.file_too_large', ['file' => 'Dockerfile']);

        $this->create($agent, $projectId)->assertHasErrors([$refusal]);

        $this->assertSame([], File::directories("{$this->demoFolder}/sources"));
    }

    public function test_a_demo_over_the_total_is_refused_and_leaves_no_copy(): void
    {
        [$agent, $projectId] = $this->writer();

        $data = MakeDemoData::from([
            'commit' => str_repeat('a', 40),
            'name' => 'Large shop',
            'file' => 'Dockerfile',
            'service' => 'web',
            'port' => 8080,
        ]);

        $this->dispatch(new CreateDemoCommand($projectId, $data, 8 * 1024 ** 3 - 1024 ** 2));

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.no_space_next')]);

        $this->assertSame(1, Demo::query()->count());
        $this->assertSame([], File::directories("{$this->demoFolder}/sources"));
    }

    public function test_nothing_is_made_where_the_journal_has_no_demo_proxy(): void
    {
        [$agent, $projectId] = $this->writer();

        config(['demos.is_available' => false]);

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.not_available')]);

        $this->assertSame(0, Demo::query()->count());
    }

    public function test_a_commit_over_the_limits_is_refused(): void
    {
        [$agent, $projectId] = $this->writer();

        $this->commitOutcome = CommitExportOutcome::TooLarge;

        $this->create($agent, $projectId)->assertHasErrors([__('demos.refusals.commit_too_large')]);
    }

    /**
     * An agent that may use Docker in its project, and the machine its demo would run on.
     *
     * @return array{Actor, string}
     */
    private function writer(): array
    {
        $agent = $this->dockerWriter();
        $projectId = $this->checkoutOf($agent)->project_id;

        Bus::fake([StartDemoRun::class, InstallDemoRuntime::class]);

        $this->fakeDemoMachine();

        return [$agent, $projectId];
    }

    /**
     * @param  Actor  $agent
     * @param  string  $projectId
     * @return TestResponse
     */
    private function create(Actor $agent, string $projectId): TestResponse
    {
        return $this->asActor($agent, fn () => JournalServer::tool(CreateDemoTool::class, [
            'project' => $projectId,
            'commit' => self::COMMIT,
            'name' => 'Weekend shop',
            'file' => 'Dockerfile',
            'service' => 'web',
            'port' => 8080,
        ]));
    }
}
