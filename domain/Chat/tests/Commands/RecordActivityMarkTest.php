<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\RecordActivityMark\RecordActivityMarkCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ActivityMarkType;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * Something an agent did beside talking shows in its own chat as one event line that reads the mark.
 */
#[TestsCommand(RecordActivityMarkCommand::class)]
final class RecordActivityMarkTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['chat_messages', 'chat_activity_marks', 'agent_stacks', 'shell_receipts'];

    public function test_the_mark_shows_once_in_the_agents_chat_as_an_event(): void
    {
        $this->journal->owner()->agent('Builder');
        $agent = $this->journal->actorCalled('Builder');
        $chat = $this->journal->run(new StartChatCommand([$this->journal->actorCalled('Owner'), $agent]))->get()->id;

        $this->journal->run(new RecordActivityMarkCommand($agent, ActivityMarkType::SkillRead, 'journal-memory'));

        $mark = ActivityMark::query()->sole();
        $line = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $mark->id)->sole();
        $this->assertSame(ChatMessageType::Event, $line->type);
        $this->assertSame(ActivityMarkType::SkillRead->line(), $mark->line);
        $this->assertSame('journal-memory', $mark->shown->value);
    }
}
