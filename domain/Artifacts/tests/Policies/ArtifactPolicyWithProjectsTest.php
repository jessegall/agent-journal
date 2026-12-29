<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Tests\Support\AssertsArtifactRights;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactPolicy::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class ArtifactPolicyWithProjectsTest extends EngineTestCase
{
    use AssertsArtifactRights;
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_the_agents_of_a_project_it_is_shared_with_read_it_until_the_share_ends(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $member = $this->agentActor();
        $outsider = $this->agentActor();
        $artifact = $this->artifactOf($agent);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));

        $this->workInProject($member, $project->id);

        $before = [
            'an agent of the project' => [$member, false, false, false],
            'an agent outside it' => [$outsider, false, false, false],
        ];

        $record = "artifact:{$artifact->id}";
        $audience = Audience::ofProject($project->id);

        $this->assertRights($artifact->id, $before);

        $this->asActor($agent, fn () => $this->dispatch(new ShareRecordCommand($record, $audience)));

        $this->assertRights($artifact->id, [
            ...$before,
            'an agent of the project' => [$member, true, false, false],
        ]);

        $this->asActor($agent, fn () => $this->dispatch(new EndRecordShareCommand($record, $audience)));

        $this->assertRights($artifact->id, $before);
    }

    /**
     * Has the one agent work in the project, and every other in none.
     */
    private function workInProject(Actor $member, string $projectId): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturnCallback(
            static fn (string $actorId): Option => $actorId === $member->actorId() ? new Some($projectId) : new None(),
        );

        $this->app->instance(WorkingProjectReader::class, $working);
    }
}
