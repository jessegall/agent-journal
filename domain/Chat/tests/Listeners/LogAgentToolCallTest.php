<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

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
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Listeners\LogAgentToolCall;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(LogAgentToolCall::class)]
final class LogAgentToolCallTest extends EngineTestCase
{
    use SeedsToolCalls;

    /**
     * The secret.
     */
    private const string SECRET = 'sk-secret-4471-never-shown';

    private string $chatId;

    private Actor $owner;

    private Actor $agent;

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

        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: $members)->id;
    }

    public function test_a_requested_tool_sends_the_chat_s_members_its_latest_activities_without_its_input(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        Event::fake([ChatAgentActivityShown::class]);

        $this->requestTool($runId, 'Read', self::SECRET);

        Event::assertDispatched(ChatAgentActivityShown::class, function (ChatAgentActivityShown $shown): bool {
            $sent = $shown->broadcastWith();

            return $shown->userId === $this->owner->actorId()
                && $sent['inboxId'] === $this->chatId
                && count($sent['activities']) === 1
                && ! str_contains((string) json_encode($sent), self::SECRET);
        });
    }

    public function test_activities_too_big_to_send_are_left_out_so_the_page_reads_them_again(): void
    {
        $title = str_repeat('x', ChatAgentActivityShown::ACTIVITIES_BYTES_LIMIT);
        $activity = new ChatAgentActivityData('one', $this->owner->actorId(), $title, new None());

        $sent = new ChatAgentActivityShown($this->owner->actorId(), $this->chatId, [$activity])->broadcastWith();

        $this->assertSame(['inboxId' => $this->chatId], $sent);
    }

    public function test_a_requested_tool_shows_its_name_and_none_of_its_input(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->requestTool($runId, 'Read', self::SECRET);

        $shown = $this->recentOf($runId, $this->chatId)[0];

        $this->assertSame($this->app->make(ToolLabelReader::class)->labelOf('Read'), $shown->title);
        $this->assertTrue($shown->subject->isEmpty());

        $haystack = json_encode($this->recentOf($runId, $this->chatId), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString(
            self::SECRET,
            $haystack,
        );
    }

    public function test_a_user_outside_the_agent_s_chat_receives_nothing(): void
    {
        $outsider = $this->newActor();
        $runId = $this->startChatRun($this->agent, $this->chatId);

        Event::fake([ChatAgentActivityShown::class]);

        $this->requestTool($runId, 'Read', self::SECRET);

        Event::assertDispatchedTimes(ChatAgentActivityShown::class, 1);

        Event::assertNotDispatched(
            ChatAgentActivityShown::class,
            static fn (ChatAgentActivityShown $shown): bool => $shown->userId === $outsider->actorId(),
        );
    }

    public function test_a_second_chat_of_the_same_agent_shows_nothing_of_the_first(): void
    {
        $secondChatId = $this->domain(InboxesApi::class)->create(label: 'Other talk', members: [
            $this->owner,
            $this->agent,
        ])->id;

        $runId = $this->startChatRun($this->agent, $this->chatId);
        $secondRunId = $this->startChatRun($this->agent, $secondChatId, 'second');

        $this->requestTool($runId, 'Read', self::SECRET);

        $this->assertCount(1, $this->recentOf($runId, $this->chatId));
        $this->assertSame([], $this->recentOf($secondRunId, $secondChatId));
    }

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

    public function test_a_tool_neither_the_journal_nor_a_driver_knows_shows_a_plain_word(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->requestTool($runId, self::SECRET, null);

        $this->assertSame(__('chat.mark_preview_filter.tool'), $this->recentOf($runId, $this->chatId)[0]->title);
    }

    public function test_a_shell_call_shows_the_command_it_runs_without_the_way_into_its_folder(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);
        $command = 'cd /work/site && grep -n needle notes.md';

        $this->requestTool($runId, 'Bash', $command, new Some(ShellCall::requested('toolu_1', $command)));

        $this->assertCount(1, $this->recentOf($runId, $this->chatId));
        $this->assertStringContainsString(
            '-n needle notes.md',
            (string) json_encode($this->recentOf($runId, $this->chatId)),
        );
        $this->assertStringNotContainsString(
            '/work/site',
            (string) json_encode($this->recentOf($runId, $this->chatId)),
        );
    }

    public function test_a_tool_of_a_subagent_shows_nothing_in_the_chat_of_its_agent(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->dispatch(new RecordHookCallCommand($runId, new HookCall(
            'PreToolUse',
            ['tool_use_id' => 'toolu_1', 'agent_id' => 'a63b'],
            ToolType::Read,
            toolName: new Some('Read'),
        ), HookResponse::neutral()));

        $this->assertSame([], $this->recentOf($runId, $this->chatId));
        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    public function test_a_new_run_starts_with_nothing_shown(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->requestTool($runId, 'Read', 'src/A.php');

        $nextRunId = $this->startChatRun($this->agent, $this->chatId, 'next');

        $this->assertSame([], $this->recentOf($nextRunId, $this->chatId));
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
