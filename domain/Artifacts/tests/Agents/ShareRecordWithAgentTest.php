<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Agents;

use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Commands\ShareRecordWithAgent\ShareRecordWithAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareRecordWithAgentCommand::class)]
final class ShareRecordWithAgentTest extends EngineTestCase
{
    use SeedsArtifacts;
    use SeedsAssignments;

    public function test_the_agent_above_lets_one_colleague_read_the_artifact_of_another(): void
    {
        $this->actor();

        [$lead, $builder] = $this->assignedFamily();
        $reviewer = $this->agentActor();
        $artifact = Artifact::query()->findOrFail($this->artifactOf($builder)->id);
        $record = RecordReference::of($artifact);
        $agents = $this->domain(AgentsApi::class);
        $policy = $this->app->make(ArtifactPolicy::class);

        $this->assertFalse($policy->view($reviewer, $artifact));

        $this->asActor($lead, fn () => $agents->shareRecord($record, $reviewer->actorId()));

        $this->assertSame([true, false], [$policy->view($reviewer, $artifact), $policy->update($reviewer, $artifact)]);
    }

    public function test_a_colleague_does_not_share_it_and_an_id_no_agent_has_is_refused(): void
    {
        $user = $this->actor();

        [$lead, $builder] = $this->assignedFamily();
        $reviewer = $this->agentActor();
        $record = new RecordReference('artifact', $this->artifactOf($builder)->id);
        $agents = $this->domain(AgentsApi::class);

        $this->assertThrows(
            fn () => $this->asActor($reviewer, fn () => $agents->shareRecord($record, $reviewer->actorId())),
            ShareRefused::class,
        );
        $this->assertThrows(
            fn () => $this->asActor($builder, fn () => $agents->shareRecord($record, $user->actorId())),
            AgentRefused::class,
        );
        $this->assertSame(0, RecordShare::query()->count());
    }
}
