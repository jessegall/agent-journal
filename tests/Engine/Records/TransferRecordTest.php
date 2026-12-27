<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Exceptions\TransferRefused;
use App\Engine\Records\Models\RecordTransfer;
use App\Mcp\JournalServer;
use App\Mcp\Tools\TransferRecordTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(TransferRecordTool::class)]
#[CommandTest(TransferRecordCommand::class)]
final class TransferRecordTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_record_belongs_to_the_receiver_and_its_history_names_who_made_it(): void
    {
        [$maker, $receiver] = [$this->agentActor(), $this->agentActor()];
        $document = $this->documentOf($maker);

        $this->asActor($maker, fn () => $this->handOver("document:{$document->id}", $receiver));

        $transfer = RecordTransfer::query()->sole();

        $this->assertSame($receiver->actorId(), $document->refresh()->actor_id);
        $this->assertSame($maker->actorId(), $transfer->giver_actor_id);
        $this->assertSame($receiver->actorId(), $transfer->receiver_actor_id);
    }

    public function test_a_user_hands_over_the_record_of_any_agent(): void
    {
        [$maker, $receiver, $user] = [$this->agentActor(), $this->agentActor(), $this->actor()];
        $document = $this->documentOf($maker);

        $this->asActor($user, fn () => $this->handOver("document:{$document->id}", $receiver));

        $this->assertSame($maker->actorId(), RecordTransfer::query()->sole()->giver_actor_id);
        $this->assertSame($receiver->actorId(), $document->refresh()->actor_id);
    }

    public function test_an_agent_cannot_hand_over_what_belongs_to_another(): void
    {
        [$maker, $stranger] = [$this->agentActor(), $this->agentActor()];
        $document = $this->documentOf($maker);

        $this->expectException(ShareRefused::class);

        $this->asActor($stranger, fn () => $this->handOver("document:{$document->id}", $stranger));
    }

    public function test_a_task_goes_with_its_own_tool(): void
    {
        $agent = $this->agentActor();
        $data = CreateTaskData::new(title: 'Count the stock', brief: 'All shelves.');
        $task = $this->asActor($agent, fn () => $this->dispatch(new CreateTaskCommand($data)));

        $this->expectException(TransferRefused::class);

        $this->asActor($agent, fn () => $this->handOver("task:{$task->id}", $this->agentActor()));
    }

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
     * Hands the record to the receiver.
     */
    private function handOver(string $record, Actor $receiver): void
    {
        $this->dispatch(new TransferRecordCommand($record, $receiver->actorId()));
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
