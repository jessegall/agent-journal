<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use App\Mcp\Tools\TransferRecordTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TransferRecordTool::class)]
final class TransferRecordToolTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_tool_hands_a_record_to_another_agent(): void
    {
        [$maker, $receiver] = [$this->agentActor(), $this->agentActor()];

        $document = $this->documentOf($maker);
        $given = ['record' => "document:{$document->id}", 'to' => $receiver->actorId()];

        $handOver = static fn () => JournalServer::tool(TransferRecordTool::class, $given);

        $this->asActor($maker, $handOver)->assertHasNoErrors();

        $this->assertSame($receiver->actorId(), $document->refresh()->actor_id);
    }

    public function test_the_tool_refuses_a_receiver_nobody_knows(): void
    {
        $maker = $this->agentActor();
        $given = ['record' => "document:{$this->documentOf($maker)->id}", 'to' => 'agent:999'];

        $handOver = static fn () => JournalServer::tool(TransferRecordTool::class, $given);

        $this->asActor($maker, $handOver)->assertHasErrors();
    }

    /**
     * A document the actor made.
     */
    private function documentOf(Actor $maker): Document
    {
        $data = CreateDocumentData::new(title: 'Stock list', body: 'Counted.');
        $document = $this->asActor($maker, fn () => $this->dispatch(new CreateDocumentCommand($data)));

        return Document::query()->whereKey($document->id)->sole();
    }
}
