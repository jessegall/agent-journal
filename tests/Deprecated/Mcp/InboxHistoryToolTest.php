<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\InboxHistoryTool;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent reads the newest messages of its inbox, read or not, newest first, and pages further back with the
 * continuation each full page gives; another inbox shows it nothing.
 */
#[TestsMcpTool(InboxHistoryTool::class)]
final class InboxHistoryToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');
        $journal->sharedInbox('Owner', 'Planner');

        return ToolCall::by($start)->arguments(['inbox_id' => $journal->sharedInboxOf('Owner', 'Planner')->id]);
    }

    public function test_the_newest_messages_come_first_and_a_continuation_reads_the_page_before(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');
        $inbox = $this->journal->sharedInbox('Owner', 'Planner')->sharedInboxOf('Owner', 'Planner');

        foreach (['first', 'second', 'third'] as $body) {
            $this->journal->postMessage('Owner', $inbox, $body);
        }

        $json = $this->journal->mcpTool($start, 'inbox_history', [
            'inbox_id' => $inbox->id,
            'limit' => 2,
        ])->json('result.structuredContent');
        $newest = $this->messagesOf($json);
        $before = $this->messagesOf($this->journal->mcpTool($start, 'inbox_history', [
            'continuation' => $newest['continuation'],
        ])->json('result.structuredContent'));

        $this->assertSame([['third', 'second'], ['first']], [$newest['bodies'], $before['bodies']]);
        $this->assertNull($before['continuation']);
    }

    public function test_an_inbox_the_agent_is_not_in_shows_nothing(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');
        $this->journal->user('Member')->idleAgent('Reviewer')->sharedInbox('Member', 'Reviewer');
        $other = $this->journal->sharedInboxOf('Member', 'Reviewer');
        $this->journal->postMessage('Member', $other, 'private');

        $read = $this->journal->mcpTool($start, 'inbox_history', ['inbox_id' => $other->id]);

        $this->assertSame([], $read->json('result.structuredContent.messages'));
    }

    /**
     * @param  array{messages: list<array{body: string}>, next_actions?: list<array{arguments: array{continuation: string}}>}  $result
     * @return array{bodies: list<string>, continuation: string|null}
     */
    private function messagesOf(array $result): array
    {
        return [
            'bodies' => array_column($result['messages'], 'body'),
            'continuation' => $result['next_actions'][0]['arguments']['continuation'] ?? null,
        ];
    }
}
