<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\States\ElsewhereMessagesState;
use Domain\Core\Agents\Tests\Support\OwesReplies;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ElsewhereMessagesState::class)]
final class ElsewhereMessagesStateTest extends EngineTestCase
{
    use OwesReplies;

    public function test_a_users_message_reaches_an_agent_at_work_in_another_chat_with_its_next_tool(): void
    {
        $this->startTurnElsewhere();

        $messageId = $this->write();

        $given = $this->wordsAfterTool();

        $this->assertStringContainsString($messageId, $given);
        $this->assertStringContainsString($this->inboxId, $given);
        $this->assertStringContainsString('Which one?', $given);
        $this->assertFalse($this->isWaiting($messageId));
        $this->assertStringNotContainsString('Which one?', $this->wordsAfterTool());
    }

    public function test_the_agent_answers_a_user_in_the_other_chat_before_its_turn_ends(): void
    {
        $this->startTurnElsewhere();

        $messageId = $this->write();

        $this->wordsAfterTool();

        $this->assertSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);

        $this->answer($messageId);

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    public function test_an_agents_message_is_shown_once_and_still_waits_for_a_turn_of_its_own(): void
    {
        $this->startTurnElsewhere();

        $messageId = $this->writeAsAgent();

        $this->assertStringContainsString($messageId, $this->wordsAfterTool());
        $this->assertStringNotContainsString($messageId, $this->wordsAfterTool());
        $this->assertContains(InboxSubject::of($this->inboxId), DriverRun::query()->sole()->subjects());
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
        $this->assertTrue($this->isWaiting($messageId));
    }

    public function test_a_message_that_came_after_the_last_tool_lets_the_agent_stop_and_waits(): void
    {
        $this->startTurnElsewhere();

        $messageId = $this->write();

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
        $this->assertTrue($this->isWaiting($messageId));
    }

    public function test_a_message_of_the_journal_waits_for_a_turn_of_its_own(): void
    {
        $this->startTurnElsewhere();

        $messageId = $this->current()->actingAsJournal($this->write(...));

        $this->assertStringNotContainsString($messageId, $this->wordsAfterTool());
        $this->assertTrue($this->isWaiting($messageId));
    }

    public function test_an_agent_in_a_terminal_gets_the_message_through_its_driver_alone(): void
    {
        $this->startTurnElsewhere(DriverRunType::Terminal);

        $messageId = $this->write();

        $this->assertStringNotContainsString($messageId, $this->wordsAfterTool());
        $this->assertTrue($this->isWaiting($messageId));
    }

    /**
     * What the agent is told with the next tool it finishes.
     */
    private function wordsAfterTool(): string
    {
        return $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');
    }

    /**
     * Whether the message still waits for a turn of the agent.
     */
    private function isWaiting(string $messageId): bool
    {
        $waiting = MessageFilters::inInbox($this->inboxId)->waitingFor($this->agent)->only($messageId);

        return $this->inboxes()->findMessages($waiting, new MessageHeaders())->isNotEmpty();
    }
}
