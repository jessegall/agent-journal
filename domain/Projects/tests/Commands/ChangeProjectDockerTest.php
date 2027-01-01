<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Dto\ContainerStart;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Events\ProjectDockerAccessChanged;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectDockerRunner;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeProjectDockerCommand::class)]
final class ChangeProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

    public function test_off_stops_the_folders_daemon_keeps_its_data_and_gives_the_next_turn_no_docker(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);
        $docker = $this->startAgent($agent);

        $this->useDocker($agent);

        $daemonName = $this->daemonNameOf($docker);

        $this->recordEvents();

        $this->dispatch(new ChangeProjectDockerCommand($checkout->project_id, $this->dataOf(DockerAction::Disable)));

        $this->assertFalse(Project::query()->findOrFail($checkout->project_id)->is_docker_allowed);
        $this->assertTrue($docker->inspectNamed($daemonName)->isEmpty());
        $refusals = array_filter($docker->execs, static fn (array $exec): bool =>
            $exec['start']->environment->valueOf('JOURNAL_DOCKER_REFUSAL')->isSameAs(new \App\Engine\Options\Some('off'))
        );
        $this->assertNotEmpty($refusals);
        $this->assertSame(1, $this->dockerStores()->count());
        $this->assertTrue($this->app->make(ProjectDockerRunner::class)->folderFor($this->startOf($agent))->isEmpty());
        $this->assertRaised(ProjectDockerAccessChanged::class);
    }

    public function test_on_gives_the_next_turn_its_folders_docker_again(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $this->dispatch(new ChangeProjectDockerCommand($checkout->project_id, $this->dataOf(DockerAction::Disable)));
        $this->dispatch(new ChangeProjectDockerCommand($checkout->project_id, $this->dataOf(DockerAction::Enable)));

        $this->assertTrue($this->app->make(ProjectDockerRunner::class)->folderFor($this->startOf($agent))->isDefined());
    }

    private function dataOf(DockerAction $action): ChangeProjectDockerData
    {
        return ChangeProjectDockerData::new($action);
    }

    private function daemonNameOf(SeenDocker $docker): string
    {
        $daemons = array_filter(
            $docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->runsDocker,
        );

        return $daemons[array_key_last($daemons)]->name;
    }
}
