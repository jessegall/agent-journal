<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Support\Data\RecordIdentity;
use Domain\Chat\Commands\ShowProjectedTranscriptSource\ShowProjectedTranscriptSourceCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A projected source gets its row in the admitted chat, read as the journal itself, whoever runs the projection.
 */
#[TestsCommand(ShowProjectedTranscriptSourceCommand::class)]
final class ShowProjectedTranscriptSourceTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['chat_messages', 'process_runs', 'agent_stacks', 'shell_receipts'];

    public function test_a_run_another_actor_owns_gets_its_record_in_the_chat(): void
    {
        $this->journal->owner()->agent('Builder');
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')];
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand($members))->get();
        $run = $this->journal->actAs('Builder')->createProcessRun('Build', 'sleep 1');

        $recordId = $this->journal->actAs('Owner')
            ->run(new ShowProjectedTranscriptSourceCommand($chat, RecordIdentity::of($run), ChatMessageType::Event))->get();

        $record = ChatMessage::query()->whereKey($recordId)->sole();
        $this->assertSame($chat, $record->inbox_id);
        $this->assertSame($run->id, $record->source_id);
        $this->assertSame(ChatMessageType::Event, $record->type);
    }
}
