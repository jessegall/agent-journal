<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(Support\WorkingProjectReader::class)]
final class WorkingProjectReaderTest extends EngineTestCase
{
    use AllowsFolderAgents;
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

        $found = $this->app->make(WorkingProjectReader::class)
            ->projectsOf([$running->actorId, $linked->actorId(), $nowhere->actorId()]);

        $this->assertEquals([$running->actorId => $second->id, $linked->actorId() => $project->id], $found);
    }

    private function projectOf(Actor $actor): string|null
    {
        return $this->app->make(WorkingProjectReader::class)->projectOf($actor->actorId())->getOrElse(null);
    }
}
