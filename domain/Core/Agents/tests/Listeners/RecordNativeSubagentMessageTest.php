<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Listeners\RecordNativeSubagentMessage;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RecordNativeSubagentMessage::class)]
final class RecordNativeSubagentMessageTest extends EngineTestCase
{
    use RecordsNativeChildren;

    /**
     * The child.
     */
    private const string CHILD = 'agent-redacted';

    public function test_the_messages_of_an_agent_and_its_child_are_kept_both_ways(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude');
        $child = $this->startedChildOf($host, $runId);

        $this->send($runId, 'subagent launch', self::CHILD, 'Use the word the shop uses.');
        $this->send($runId, 'subagent tool call', 'main', 'Shall I start with German?');

        $kept = SubagentMessage::query()
            ->where('type', SubagentMessageType::Message)
            ->where('agent_id', $child->id)
            ->oldest('id')
            ->get();

        $this->assertSame(
            ['Use the word the shop uses.', 'Shall I start with German?'],
            $kept->map(static fn (SubagentMessage $message): string => $message->body->get())->all(),
        );
        $this->assertSame([false, true], $kept->pluck('is_by_subagent')->all());
    }

    public function test_a_message_that_was_not_sent_or_is_for_somebody_else_is_no_message_of_the_two(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude');

        $this->startedChildOf($host, $runId);

        $this->send($runId, 'subagent launch', self::CHILD, 'Hello.', isSent: false);
        $this->send($runId, 'subagent launch', 'another-session', 'Hello.');
        $this->send($runId, 'subagent tool call', 'another-child', 'Hello.');

        $this->assertFalse(SubagentMessage::query()->where('type', SubagentMessageType::Message)->exists());
    }

    /**
     * Plays the finished message tool, in the place of the recorded call that the agent or its child made.
     */
    private function send(string $runId, string $call, string $recipient, string $words, bool $isSent = true): void
    {
        $this->play($runId, 'claude', $call, changes: [
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'SendMessage',
            'tool_use_id' => hash('sha256', $words.$recipient),
            'tool_input' => [
                'to' => $recipient,
                'summary' => 'About the texts',
                'message' => $words,
            ],
            'tool_response' => ['success' => $isSent],
        ]);
    }
}
