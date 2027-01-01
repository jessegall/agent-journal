<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(Support\WorkingProjectReader::class)]
final class WorkingProjectReaderTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use CountsDatabaseQueries;
    use SeedsAgentProjects;
    use SeedsNativeHosts;

    public function test_an_agent_works_in_the_project_of_the_folder_its_run_has_open(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();

        $this->assertNull($this->projectOf($host));

        $this->mountedRunOf($host, 'claude');

        $this->assertSame($checkout->project_id, $this->projectOf($host));
    }

    public function test_of_two_projects_it_works_in_the_one_its_run_has_open(): void
    {
        $this->actor();

        $first = $this->readyProject('/projects/atlas');
        $second = $this->readyProject('/projects/borealis');
        $agent = $this->agentWithProjects($first, $second);

        $this->mountedRunOf($agent, 'claude');

        $this->assertSame($second->id, $this->projectOf($agent));
    }

    #[WritesRecords('a folder Docker could not make ready')]
    public function test_a_folder_that_failed_does_not_count(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->mountedRunOf($host, 'claude');

        ProjectCheckout::query()->activeOf($host->actorId)->update(['status' => ProjectCheckoutStatus::Failed]);

        $this->assertNull($this->projectOf($host));
    }

    public function test_a_read_only_share_works_in_the_project_of_its_source_checkout(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $reader = $this->readerOf($host, $this->mountedRunOf($host, 'claude'));

        $this->mountedRunOf($reader, 'codex');

        $this->assertSame($checkout->project_id, $this->projectOf($reader));
    }

    public function test_between_turns_an_agent_works_in_the_project_its_last_run_mounted(): void
    {
        $this->actor();
        $first = $this->readyProject('/projects/atlas');
        $second = $this->readyProject('/projects/borealis');
        $agent = $this->agentWithProjects($first, $second);
        [, $previous] = $this->checkoutsOf($agent);
        $folder = new Some(Support\ProjectFolderSource::FOLDER);
        $mount = new Some($previous->mountKey());
        $run = $this->runOf($agent->actorId, 'claude', $folder, $mount, DriverRunType::Turn);
        $this->dispatch(new EndDriverRunCommand($run));

        $this->assertSame($first->id, $this->projectOf($agent));

        $open = $this->runOf($agent->actorId, 'codex');

        $this->assertNull($this->projectOf($agent));
        $reader = $this->app->make(WorkingProjectReader::class);
        $this->assertSame([], $reader->projectsOf([$agent->actorId]));

        $this->dispatch(new EndDriverRunCommand($open));

        $this->assertNull($this->projectOf($agent));
        $this->assertSame([], $reader->projectsOf([$agent->actorId]));
    }

    #[WritesRecords('a checkout whose folder failed after the run ended')]
    public function test_an_idle_agent_loses_its_project_when_the_checkout_stops_being_ready(): void
    {
        [$agent, $checkout] = $this->hostWithCheckout();
        $run = $this->mountedRunOf($agent, 'claude');
        $this->dispatch(new EndDriverRunCommand($run));

        ProjectCheckout::query()->whereKey($checkout->id)->update(['status' => ProjectCheckoutStatus::Failed]);

        $this->assertNull($this->projectOf($agent));
        $reader = $this->app->make(WorkingProjectReader::class);
        $this->assertSame([], $reader->projectsOf([$agent->actorId]));
    }

    public function test_a_ready_copy_of_another_generation_does_not_count_even_when_another_run_mounted_it(): void
    {
        [$agent, $checkout] = $this->hostWithCheckout();
        $other = $this->host();
        $folder = new Some(Support\ProjectFolderSource::FOLDER);
        $oldMount = new Some($checkout->id.ProjectCheckout::GENERATION_MARK.str_repeat('a', 26));
        $mount = new Some($checkout->mountKey());

        $oldRun = $this->runOf($agent->actorId, 'claude', $folder, $oldMount, DriverRunType::Turn);
        $newRun = $this->runOf($other->actorId, 'codex', $folder, $mount, DriverRunType::Turn);
        $this->dispatch(new EndDriverRunCommand($oldRun));
        $this->dispatch(new EndDriverRunCommand($newRun));

        $reader = $this->app->make(WorkingProjectReader::class);
        $this->assertNull($this->projectOf($agent));
        $this->assertSame([$other->actorId => $checkout->project_id], $reader->projectsOf([
            $agent->actorId,
            $other->actorId,
        ]));
    }

    public function test_an_agent_on_a_users_machine_works_in_the_project_of_the_linked_folder(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $this->assertSame($project->id, $this->projectOf($agent));
    }

    public function test_several_agents_are_read_together(): void
    {
        $this->actor();

        $first = $this->readyProject('/projects/atlas');
        $second = $this->readyProject('/projects/borealis');
        $running = $this->agentWithProjects($first, $second);
        $this->mountedRunOf($running, 'claude');
        $linked = $this->agentActor();
        $project = $this->projectWithFolderAgents($this->actor());
        $this->asActor($linked, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));
        $nowhere = $this->agentActor();
        $docker = $this->agentsDocker();
        [$idle, $idleCheckout] = $this->hostWithCopy($first, $docker, FolderMode::SeparateCopy);
        $idleRun = $this->mountedRunOf($idle, 'codex');
        $this->dispatch(new EndDriverRunCommand($idleRun));

        $reader = $this->app->make(WorkingProjectReader::class);
        $actorIds = [$running->actorId, $linked->actorId(), $nowhere->actorId(), $idle->actorId];
        $expected = [
            $running->actorId => $second->id,
            $linked->actorId() => $project->id,
            $idle->actorId => $idleCheckout->project_id,
        ];

        $tables = $this->tablesAskedBy(function () use ($reader, $actorIds, $expected): void {
            $this->assertEquals($expected, $reader->projectsOf($actorIds));
        });

        $this->assertCount(2, array_keys($tables, 'driver_runs', true));
        $this->assertCount(2, array_keys($tables, 'project_checkouts', true));
    }

    private function projectOf(Actor $actor): string|null
    {
        return $this->app->make(WorkingProjectReader::class)->projectOf($actor->actorId())->getOrElse(null);
    }
}
