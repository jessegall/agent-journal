<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Engine\Pages\Enums\Icon;
use Domain\Chat\Commands\MarkContextStart\MarkContextStartCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A context start shows as a mark in the agent's chat: a session start is a checked line, a compaction a line across
 * the whole chat, and an agent in no chat is shown nowhere.
 */
#[TestsCommand(MarkContextStartCommand::class)]
final class MarkContextStartTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['chat_messages', 'chat_activity_marks', 'agent_stacks', 'shell_receipts'];

    public function test_a_session_start_is_a_checked_line_and_a_compaction_runs_across_the_chat(): void
    {
        $this->journal->owner()->agent('Builder');
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')];
        $chat = $this->journal->run(new StartChatCommand($members))->get()->id;
        $builder = $this->journal->actorCalled('Builder');

        $this->journal->run(new MarkContextStartCommand($builder, ContextStartType::Start));
        $this->journal->run(new MarkContextStartCommand($builder, ContextStartType::Compact));

        [$started, $compacted] = ActivityMark::query()->orderBy('id')->get()->map->shown->all();
        $lines = ChatMessage::query()->where('inbox_id', $chat)->where('type', ChatMessageType::Event)->count();
        $this->assertSame(2, $lines);
        $startedLook = [$started->icon, $started->state, $started->width];
        $this->assertSame([Icon::Done, StateMark::Done, CardWidth::Fitted], $startedLook);
        $this->assertSame([Icon::Compacted, CardWidth::Full], [$compacted->icon, $compacted->width]);
    }

    public function test_an_agent_in_no_chat_is_shown_nowhere(): void
    {
        $this->journal->owner()->agent('Builder');

        $this->journal->run(new MarkContextStartCommand($this->journal->actorCalled('Builder'), ContextStartType::Start));

        $this->assertSame(0, ActivityMark::query()->count());
    }
}
