<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Agents;

use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Commands\EndRecordShareWithAgent\EndRecordShareWithAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndRecordShareWithAgentCommand::class)]
final class EndRecordShareWithAgentTest extends EngineTestCase
{
    use SeedsArtifacts;
    use SeedsAssignments;

    public function test_who_has_the_record_takes_it_back_and_the_agent_it_was_shared_with_does_not(): void
    {
        $this->actor();

        [$lead, $builder] = $this->assignedFamily();
        $reviewer = $this->agentActor();
        $record = new RecordReference('artifact', $this->artifactOf($builder)->id);
        $agents = $this->domain(AgentsApi::class);

        $this->asActor($builder, fn () => $agents->shareRecord($record, $reviewer->actorId()));

        $this->assertThrows(
            fn () => $this->asActor($reviewer, fn () => $agents->endRecordShare($record, $reviewer->actorId())),
            ShareRefused::class,
        );
        $this->assertSame(1, RecordShare::query()->count());

        $this->asActor($lead, fn () => $agents->endRecordShare($record, $reviewer->actorId()));

        $this->assertSame(0, RecordShare::query()->count());
    }
}
