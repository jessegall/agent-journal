<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Exceptions\TransferRefused;
use App\Engine\Records\Models\RecordTransfer;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\HandOverRecordToAgent\HandOverRecordToAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Models\Document;
use Domain\Documents\Policies\DocumentPolicy;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandOverRecordToAgentCommand::class)]
final class HandOverRecordToAgentTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsDocuments;

    public function test_the_lead_gives_the_document_of_one_child_to_another_that_can_change_it(): void
    {
        $this->actor();

        [$lead, $first] = $this->assignedFamily();
        $next = $this->childOf($lead);
        $id = $this->asActor($first, fn (): string => $this->document()->id);
        $record = new RecordReference('document', $id);
        $agents = $this->domain(AgentsApi::class);
        $policy = $this->app->make(DocumentPolicy::class);

        $this->asActor($lead, fn () => $agents->handOverRecord($record, $next->actorId()));
        $this->asActor($lead, fn () => $agents->handOverRecord($record, $next->actorId()));

        $document = Document::query()->findOrFail($id);

        $this->assertTrue($policy->update($next, $document)->allowed());
        $this->assertSame(1, RecordTransfer::query()->count());
    }

    public function test_a_record_from_outside_and_an_id_no_agent_has_are_refused(): void
    {
        $user = $this->actor();

        [$lead, $first] = $this->assignedFamily();
        $stranger = $this->agentActor();
        $id = $this->asActor($first, fn (): string => $this->document()->id);
        $record = new RecordReference('document', $id);
        $agents = $this->domain(AgentsApi::class);
        $unknown = '01JAAAAAAAAAAAAAAAAAAAAAAA';

        $this->assertThrows(
            fn () => $this->asActor($stranger, fn () => $agents->handOverRecord($record, $stranger->actorId())),
            ShareRefused::class,
        );
        $this->assertThrows(
            fn () => $this->asActor($lead, fn () => $agents->handOverRecord($record, $unknown)),
            TransferRefused::class,
        );
        $this->assertThrows(
            fn () => $this->asActor($lead, fn () => $agents->handOverRecord($record, $user->actorId())),
            AgentRefused::class,
        );
        $this->assertSame(0, RecordTransfer::query()->count());
    }
}
