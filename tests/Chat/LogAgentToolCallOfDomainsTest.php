<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Listeners\LogAgentToolCall;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(LogAgentToolCall::class)]
final class LogAgentToolCallOfDomainsTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->actor();
        $this->agent = $this->newActor();

        $members = [$this->owner, $this->agent];

        $this->chatId = $this->openInbox('Talk', $members)->id;
    }

    private const string SECRET = 'sk-secret-4471-never-shown';

    private string $chatId;

    private Actor $agent;

    public function test_a_journal_tool_shows_its_words(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->requestTool($runId, 'mcp__journal__tasks_create', self::SECRET);

        $shown = $this->recentOf($runId, $this->chatId)[0];
        $expected = $this->app->make(ToolLabelReader::class)->labelOf('mcp__journal__tasks_create');

        $this->assertSame(
            $expected,
            $shown->title,
        );

        $this->assertTrue($shown->subject->isEmpty());
    }

    /**
     * @param  string  $runId
     * @param  string  $tool
     * @param  string|null  $detail
     * @param  Option<ShellCall>  $shell
     */
    private function requestTool(string $runId, string $tool, string|null $detail, Option $shell = new None()): void
    {
        $call = new HookCall(
            'PreToolUse',
            ['tool_use_id' => 'toolu_1'],
            ToolType::Other,
            toolName: new Some($tool),
            shellCall: $shell,
            toolSummary: Option::fromValue($detail),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * What the chat shows of the run.
     *
     * @param  string  $runId
     * @param  string  $chatId
     * @return list<ChatAgentActivityData>
     */
    private function recentOf(string $runId, string $chatId): array
    {
        $origin = new RunOrigin($runId, $this->agent->actorId(), InboxSubject::of($chatId));

        return $this->app->make(AgentActivityFeed::class)->recentOf($origin);
    }
}
