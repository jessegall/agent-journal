<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Actors\DefaultInboxes;
use Domain\Chat\Commands\RecordActivityMark\RecordActivityMarkCommand;
use Domain\Chat\Enums\ActivityMarkKind;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * Something an agent did beside talking shows in its own chat as one event line that reads the mark.
 */
#[TestsCommand(RecordActivityMarkCommand::class)]
final class RecordActivityMarkTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = ['chat_messages', 'chat_activity_marks', 'agent_stacks', 'shell_receipts'];

    public function test_the_mark_shows_once_in_the_agents_own_chat_as_an_event(): void
    {
        $this->journal->owner()->agent('Builder');
        $agent = $this->journal->actorCalled('Builder');

        $this->journal->run(new RecordActivityMarkCommand($agent, ActivityMarkKind::SkillRead, 'journal-memory'));

        $mark = ActivityMark::query()->sole();
        $inboxId = $this->app->make(DefaultInboxes::class)->idOf($agent);
        $line = ChatMessage::query()->where('inbox_id', $inboxId)->where('source_id', $mark->id)->sole();
        $this->assertSame(ChatMessageType::Event, $line->type);
        $this->assertSame(ActivityMarkKind::SkillRead->line('journal-memory'), $mark->line);
    }
}
