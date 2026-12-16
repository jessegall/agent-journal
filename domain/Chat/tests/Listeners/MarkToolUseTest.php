<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Override;
use PhpOption\None;
use PhpOption\Some;

#[ListenerTest(MarkToolUse::class)]
final class MarkToolUseTest extends EngineTestCase
{
    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    private const string SEARCH = 'mcp__journal__search';

    private const string SEARCH_RESULT = '[{"key":"task:1"},{"key":"doc:2"}]';

    private const string REQUEST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE1';

    private const string SECOND_REQUEST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE2';

    private const string FINISH_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE3';

    public function test_a_tool_call_of_an_inbox_run_draws_a_using_mark(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled('run', $actorId, "inbox:{$this->chatId}", 'PreToolUse', 'Bash', None::create(), new Some('npm test'), None::create(), None::create(), None::create(), hookId: self::REQUEST_ID, decision: HookDecision::Neutral, wasStopped: false, isAfterCompaction: false));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => $this->chatId, 'type' => 'using', 'subject' => 'Bash']);
    }

    public function test_a_tool_calls_mark_keeps_the_id_the_journal_gave_the_request(): void
    {
        $actorId = $this->actor()->getKey();
        $runId = $this->workInRun($this->actor(), "inbox:{$this->chatId}")->id;
        $shell = ShellCall::requested(self::REQUEST_ID, 'npm test');

        $this->app->make(Dispatcher::class)->dispatch(new HookCalled($runId, $actorId, "inbox:{$this->chatId}", 'PreToolUse', 'Bash', new Some($shell), new Some('npm test'), new Some('toolu_7'), None::create(), None::create(), hookId: self::REQUEST_ID, decision: HookDecision::Neutral, wasStopped: false, isAfterCompaction: false));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => $this->chatId, 'tool_call_id' => self::REQUEST_ID]);
    }

    public function test_a_finished_journal_search_gives_its_mark_the_number_of_results(): void
    {
        $runId = $this->workInRun($this->actor(), "inbox:{$this->chatId}")->id;

        $this->recordCall($runId, 'PreToolUse', ['tool_use_id' => 'toolu_9'], self::REQUEST_ID);

        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => self::SEARCH_RESULT,
        ], self::FINISH_ID);

        $details = ChatMark::query()->ofToolCall(self::REQUEST_ID)->firstOrFail()->details->toArray();

        $this->assertStringStartsWith('2', $details[0]['value']);
    }

    public function test_a_finish_whose_id_the_driver_reused_gives_no_mark_a_result(): void
    {
        $runId = $this->workInRun($this->actor(), "inbox:{$this->chatId}")->id;

        $this->recordCall($runId, 'PreToolUse', ['tool_use_id' => 'toolu_9'], self::REQUEST_ID);
        $this->recordCall($runId, 'PreToolUse', ['tool_use_id' => 'toolu_9'], self::SECOND_REQUEST_ID);

        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => self::SEARCH_RESULT,
        ], self::FINISH_ID);

        $details = ChatMark::query()->ofToolCall(self::REQUEST_ID)->firstOrFail()->details->toArray();

        $this->assertNotContains(__('chat.listeners.mark_tool_use.result_label'), array_column($details, 'label'));
    }

    /**
     * Records a journal search hook call of the run under the id the journal gave it.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  string  $hookId
     * @return void
     */
    private function recordCall(string $runId, string $event, array $payload, string $hookId): void
    {
        $call = new HookCall($event, self::SEARCH, None::create(), $payload, ToolType::Other, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call->withHookId($hookId), HookResponse::neutral()));
    }
}
