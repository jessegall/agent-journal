<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Events\HookCalled;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedToolAnswer;

#[TestSubject(MarkToolUse::class)]
final class MarkToolUseTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsToolCalls;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chatId = $this->openInbox('Talk', [$this->actor()])->id;
    }

    private const string REASON = 'Read your overview first.';

    private const string SEARCH = 'mcp__journal__search';

    private const string SEARCH_RESULT = '[{"key":"task:1"},{"key":"doc:2"}]';

    private const string REQUEST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE1';

    private const string SECOND_REQUEST_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE2';

    private const string FINISH_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE3';

    public function test_a_tool_call_of_an_inbox_run_draws_a_using_mark(): void
    {
        $actorId = $this->actor()->actorId();

        $call = new HookCalled(
            'run',
            $actorId,
            "inbox:{$this->chatId}",
            'PreToolUse',
            toolName: new Some('Bash'),
            shell: None::create(),
            detail: new Some('npm test'),
            toolUseId: None::create(),
            response: None::create(),
            workingFolder: None::create(),
            hookId: self::REQUEST_ID,
            decision: HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
        );
        $send = fn () => $this->app->make(Dispatcher::class)->dispatch($call);
        $queries = $this->queriesOn('inboxes', $send);
        $bindings = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select * from "inboxes"'));

        $this->assertCount(1, $bindings, implode("\n", $queries));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $this->chatId,
            'type' => 'using',
            'subject' => 'Bash',
        ]);
    }

    public function test_a_search_on_the_web_keeps_its_words(): void
    {
        $actorId = $this->actor()->actorId();

        $this->app->make(Dispatcher::class)->dispatch(
            new HookCalled(
                'run',
                $actorId,
                "inbox:{$this->chatId}",
                'PreToolUse',
                toolName: new Some('WebSearch'),
                shell: None::create(),
                detail: new Some('Vite news'),
                toolUseId: None::create(),
                response: None::create(),
                workingFolder: None::create(),
                hookId: self::REQUEST_ID,
                decision: HookDecision::Neutral,
                wasStopped: false,
                changesContext: false,
            ),
        );

        $mark = ChatMark::query()->inInbox($this->chatId)->firstOrFail();

        $this->assertSame('Vite news', $mark->details[0]->value);
    }

    #[TestWith(['ToolSearch', []])]
    #[TestWith(['WebSearch', ['select:Read']])]
    public function test_a_line_shows_what_a_tool_was_given_only_for_a_tool_that_says_so(string $tool, array $shown): void
    {
        $data = CreateChatMarkData::requestOf($tool, Icon::Activity, new Some('select:Read'));
        $mark = $this->dispatch(new CreateChatMarkCommand($this->chatId, $data));

        $details = $this->app->make(MarkSummary::class)->publicDetails($mark);

        $this->assertSame($shown, array_column($details, 'value'));
    }

    public function test_a_shell_call_draws_no_line_as_its_process_shows(): void
    {
        $this->hookCalled($this->shellCallDecided(HookDecision::Neutral));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    public function test_a_shell_call_reads_no_chat_and_still_draws_its_line_when_it_is_refused(): void
    {
        $listener = $this->app->make(MarkToolUse::class);
        $allowed = $this->shellCallDecided(HookDecision::Neutral);

        $this->assertSame([], $this->queriesOn('inboxes', static fn () => $listener->handle($allowed)));

        $listener->handle($this->shellCallDecided(HookDecision::Deny));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $this->chatId,
            'type' => ChatMarkType::Refused->value,
        ]);
    }

    public function test_the_same_request_made_twice_draws_two_lines(): void
    {
        $runId = $this->startChatRun($this->actor(), $this->chatId);

        $this->enterChatRun($runId);

        $this->useTool($runId, 'mcp__journal__plans_index', ToolType::Other);
        $this->useTool($runId, 'mcp__journal__plans_index', ToolType::Other);

        $this->assertSame(2, ChatMark::query()->inInbox($this->chatId)->count());
    }

    public function test_sending_a_message_draws_no_request_line(): void
    {
        $this->requestIn('mcp__journal__messages_create', HookDecision::Neutral);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    public function test_a_refused_request_draws_one_line_that_reads_request_refused(): void
    {
        $hookId = $this->requestIn('mcp__journal__plans_index', HookDecision::Deny);

        $mark = ChatMark::query()->forToolCall($hookId)->firstOrFail();

        $this->assertSame(ChatMarkType::Refused, $mark->type);
        $this->assertSame(__('chat.mark_summary.request_refused'), $mark->details->toArray()[0]['value']);
    }

    public function test_a_refused_command_reads_as_its_tool_and_opens_with_the_reason(): void
    {
        $actor = $this->actor();
        $chatId = $this->openInbox('Talk', [$actor])->id;
        $runId = $this->startChatRun($actor, $chatId, driver: StreamJsonDriver::class);
        $hooks = $this->app->make(AccountProviderRegistry::class)->hooksOfDriver(StreamJsonDriver::class);

        $request = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Bash',
            'tool_use_id' => 'call-1',
            'tool_input' => ['command' => 'sleep 12'],
        ]);

        $refusal = new HookResponse(HookDecision::Deny, new Some(self::REASON));

        $this->dispatch(new RecordHookCallCommand($runId, $request, $refusal));

        $mark = ChatMark::query()->inInbox($chatId)->sole();
        $title = $this->app->make(MarkSummary::class)->title($mark->text(), $mark->calledTool());

        $this->assertSame(__('core.drivers.claude.account.tool_labels.bash'), $title);

        $this->assertDialog(
            "/chats/{$chatId}",
            DialogReferenceData::forRecord(MarkDialog::class, $mark->id),
            fn (AssertableInertia $read) => $read
                ->where('dialog.facts.0.value', __('chat.mark_summary.request_refused'))
                ->where('dialog.facts.1.label', __('chat.mark_dialog.reason_label'))
                ->where('dialog.facts.1.value', self::REASON),
        );
    }

    public function test_a_stopped_run_draws_nothing(): void
    {
        $actorId = $this->actor()->actorId();

        $this->hookCalled(
            new HookCalled(
                'run',
                $actorId,
                "inbox:{$this->chatId}",
                'PreToolUse',
                toolName: new Some('mcp__journal__plans_index'),
                shell: None::create(),
                detail: None::create(),
                toolUseId: None::create(),
                response: None::create(),
                workingFolder: None::create(),
                hookId: self::REQUEST_ID,
                decision: HookDecision::Neutral,
                wasStopped: true,
                changesContext: false,
            ),
        );

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    public function test_a_finished_journal_search_gives_its_mark_the_number_of_results(): void
    {
        $runId = $this->workInRun($this->actor(), $this->chatId)->id;

        $this->recordCall($runId, 'PreToolUse', ['tool_use_id' => 'toolu_9'], self::REQUEST_ID);

        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => self::SEARCH_RESULT,
        ], self::FINISH_ID);

        $details = ChatMark::query()->forToolCall(self::REQUEST_ID)->firstOrFail()->details->toArray();

        $this->assertStringStartsWith('2', $details[0]['value']);
    }

    #[TestWith(['ofClaude'])]
    #[TestWith(['ofCodex'])]
    public function test_a_journal_search_keeps_the_words_and_every_hit_on_its_original_mark(string $driver): void
    {
        $runId = $this->workInRun($this->current()->actor(), $this->chatId)->id;
        $rows = array_fill(0, 7, [
            'record' => "inbox:{$this->chatId}",
            'title' => 'Evening reminder',
            'href' => route('inboxes.show', $this->chatId, absolute: false),
        ]);

        $this->recordCall($runId, 'PreToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_input' => [
                'words' => 'evening reminder',
                'record' => "inbox:{$this->chatId}",
            ],
        ], self::REQUEST_ID);

        $answer = json_encode($rows, JSON_THROW_ON_ERROR);

        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => RecordedToolAnswer::{$driver}($answer),
        ], self::FINISH_ID);

        $mark = ChatMark::query()->inInbox($this->chatId)->sole();
        $search = $mark->foundSearch()->get();

        $this->assertSame(self::REQUEST_ID, $mark->tool_call_id->get());
        $this->assertSame('evening reminder', $search->words);
        $this->assertSame(__('chat.search_mark.record', ['record' => 'Talk']), $search->place);
        $this->assertSame(7, $search->count);
        $this->assertCount(7, $search->hits);
        $this->assertSame('Evening reminder', $search->hits[0]->title);
        $this->assertSame($rows[0]['href'], $search->hits[0]->href->get());
    }

    #[TestWith(['ofClaude'])]
    #[TestWith(['ofCodex'])]
    public function test_a_search_in_the_chats_shows_each_message_with_its_writer_and_counts_them(string $driver): void
    {
        $runId = $this->workInRun($this->current()->actor(), $this->chatId)->id;

        $answer = json_encode([[
            'record' => "inbox:{$this->chatId}",
            'title' => 'Talk',
            'messages' => 90,
            'matches' => [[
                'attribute' => 'messages.body',
                'part' => 12,
                'line' => 'The task in focus stands first.',
                'message' => self::REQUEST_ID,
                'from' => 'Ada',
                'at' => '2026-12-26T18:00:00+00:00',
            ]],
        ]], JSON_THROW_ON_ERROR);

        $this->recordCall($runId, 'PreToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_input' => ['words' => 'in focus'],
        ], self::REQUEST_ID);

        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => RecordedToolAnswer::{$driver}($answer),
        ], self::FINISH_ID);

        $search = ChatMark::query()->inInbox($this->chatId)->sole()->foundSearch()->get();
        $message = $search->hits[0]->messages[0];

        $this->assertSame(90, $search->count);
        $this->assertSame('Ada', $message->writer);
        $this->assertStringContainsString('in focus', $message->line->get());
    }

    #[TestWith(['task', 'in tasks'])]
    #[TestWith(['help', 'in the help'])]
    #[TestWith(['inbox', 'in chats'])]
    public function test_a_search_of_one_record_type_names_it_as_a_user_knows_it_when_there_are_no_results(
        string $type,
        string $place,
    ): void {
        $runId = $this->workInRun($this->actor(), $this->chatId)->id;
        $this->recordCall($runId, 'PreToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_input' => [
                'words' => 'translation',
                'type' => $type,
            ],
        ], self::REQUEST_ID);
        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => '[]',
        ], self::FINISH_ID);

        $search = ChatMark::query()->inInbox($this->chatId)->sole()->foundSearch()->get();

        $this->assertSame($place, $search->place);
        $this->assertSame(0, $search->count);
        $this->assertSame([], $search->hits);
    }

    public function test_finishing_a_shell_search_leaves_the_chat_marks_without_search_results(): void
    {
        $runId = $this->startChatRun($this->actor(), $this->chatId);
        $this->enterChatRun($runId);
        $command = "rg -n 'Evening reminder' app";
        $toolId = 'toolu_search';
        $shell = ShellCall::requested(self::REQUEST_ID, $command);
        $input = [
            'tool_use_id' => $toolId,
            'tool_input' => ['command' => $command],
        ];
        $output = [
            ...$input,
            'tool_response' => ['stdout' => "app/Notice.php:18:Evening reminder\n"],
        ];
        $toolName = new Some('Bash');
        $request = new HookCall(
            'PreToolUse',
            $input,
            ToolType::Shell,
            toolName: $toolName,
            shellCall: new Some($shell),
        );
        $finished = new HookCall('PostToolUse', $output, ToolType::Shell, toolName: $toolName);

        $this->dispatch(new RecordHookCallCommand($runId, $request, HookResponse::neutral()));
        $marks = ChatMark::query()->inInbox($this->chatId)->count();

        $this->dispatch(new RecordHookCallCommand($runId, $finished, HookResponse::neutral()));

        $this->assertSame($marks, ChatMark::query()->inInbox($this->chatId)->count());
        $this->assertFalse(ChatMark::query()->inInbox($this->chatId)->whereNotNull('search')->exists());
    }

    public function test_a_finish_whose_id_the_driver_reused_gives_no_mark_a_result(): void
    {
        $runId = $this->workInRun($this->actor(), $this->chatId)->id;

        $this->recordCall($runId, 'PreToolUse', ['tool_use_id' => 'toolu_9'], self::REQUEST_ID);
        $this->recordCall($runId, 'PreToolUse', ['tool_use_id' => 'toolu_9'], self::SECOND_REQUEST_ID);

        $this->recordCall($runId, 'PostToolUse', [
            'tool_use_id' => 'toolu_9',
            'tool_response' => self::SEARCH_RESULT,
        ], self::FINISH_ID);

        $details = ChatMark::query()->forToolCall(self::REQUEST_ID)->firstOrFail()->details->toArray();

        $this->assertNotContains(MarkDetailType::Result->value, array_column($details, 'label'));
    }

    /**
     * Records a request of the tool in a run of the chat, answered with the decision, and gives the hook call's id.
     */
    private function requestIn(string $toolName, HookDecision $decision): string
    {
        $runId = $this->startChatRun($this->actor(), $this->chatId);

        $this->enterChatRun($runId);

        return $this->useTool($runId, $toolName, ToolType::Other, decision: $decision);
    }

    /**
     * A shell call an agent requests in the chat, with the decision on it.
     */
    private function shellCallDecided(HookDecision $decision): HookCalled
    {
        return new HookCalled(
            'run',
            $this->actor()->actorId(),
            "inbox:{$this->chatId}",
            'PreToolUse',
            toolName: new Some('Bash'),
            shell: new Some(ShellCall::requested(self::REQUEST_ID, 'npm test')),
            detail: new Some('npm test'),
            toolUseId: new Some('toolu_7'),
            response: None::create(),
            workingFolder: None::create(),
            hookId: self::REQUEST_ID,
            decision: $decision,
            wasStopped: false,
            changesContext: false,
        );
    }

    /**
     * Listens to the hook call, as the journal sends it to every listener.
     */
    private function hookCalled(HookCalled $call): void
    {
        $this->app->make(Dispatcher::class)->dispatch($call);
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
        $call = new HookCall(
            $event,
            $payload,
            ToolType::Other,
            toolName: new Some(self::SEARCH),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call->withHookId($hookId), HookResponse::neutral()));
    }
}
