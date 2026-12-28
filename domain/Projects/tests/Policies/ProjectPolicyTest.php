<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\Policies\ProjectPolicy;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectPolicy::class)]
final class ProjectPolicyTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_projects_can_be_used_by_anyone_and_managed_only_by_the_owners_user_or_a_journal_owner(): void
    {
        $person = $this->actor();
        $maker = $this->agentActor();
        $sameUserAgent = $this->agentActor();
        $otherUser = $this->actor();
        $otherAgent = $this->agentActor();
        $journalOwner = $this->actingOwner();

        foreach ([$this->projectOf($person), $this->projectOf($maker)] as $project) {
            $this->assertProjectAccess($project, $person, canManage: true);
            $this->assertProjectAccess($project, $maker, canManage: true);
            $this->assertProjectAccess($project, $sameUserAgent, canManage: true);
            $this->assertProjectAccess($project, $journalOwner, canManage: true);
            $this->assertProjectAccess($project, $otherUser, canManage: false);
            $this->assertProjectAccess($project, $otherAgent, canManage: false);
        }
    }

    /**
     * Creates a project with the given actor as its owner.
     */
    private function projectOf(Actor $owner): Project
    {
        $data = CreateProjectData::new('Atlas');
        $command = new CreateProjectCommand($data);
        $created = $this->asActor($owner, fn () => $this->dispatch($command));

        return Project::findById($created->id)->get();
    }

    /**
     * Checks the ordinary Gate decisions for a project.
     */
    private function assertProjectAccess(Project $project, Actor $actor, bool $canManage): void
    {
        $gate = Gate::forUser($actor);

        $this->assertTrue($gate->allows('use', $project));
        $this->assertSame($canManage, $gate->allows('update', $project));
        $this->assertSame($canManage, $gate->allows('delete', $project));
    }
}
