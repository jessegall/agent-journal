<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Listeners\MarkToolUse;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[ListenerTest(MarkToolUse::class)]
final class MarkToolUseOfDomainsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsToolCalls;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chatId = $this->openInbox('Talk', [$this->actor()])->id;
    }

    private string $chatId;

    private const string DELETE = 'mcp__journal__documents_delete';

    /**
     * What Claude sends for a tool that failed.
     */
    private const array CLAUDE_FAILURE = [
        'hook_event_name' => 'PostToolUseFailure',
        'error' => 'Only its maker deletes it.',
    ];

    /**
     * What Claude may send beside it for the same tool.
     */
    private const array CLAUDE_FINISH = [
        'hook_event_name' => 'PostToolUse',
        'tool_response' => 'Error: Only its maker deletes it.',
    ];

    /**
     * What Codex sends for a tool of a server that failed.
     */
    private const array CODEX_FAILURE = [
        'hook_event_name' => 'PostToolUse',
        'tool_response' => [
            'isError' => true,
            'content' => [['type' => 'text', 'text' => 'Only its maker deletes it.']],
        ],
    ];

    public function test_a_plan_request_draws_one_line_with_the_plan_icon_and_none_of_its_input(): void
    {
        $hookId = $this->requestIn('mcp__journal__plans_index', HookDecision::Neutral);

        $mark = ChatMark::query()->forToolCall($hookId)->firstOrFail();

        $this->assertSame([ChatMarkType::Using, Icon::Flag->value, []], [
            $mark->type,
            $mark->icon->get(),
            $mark->details->toArray(),
        ]);
    }

    public function test_asking_a_question_draws_no_request_line(): void
    {
        $this->requestIn('mcp__journal__questions_create', HookDecision::Neutral);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    public function test_starting_a_child_draws_no_request_line(): void
    {
        $runId = $this->startChatRun($this->actor(), $this->chatId);

        $this->enterChatRun($runId);
        $this->useTool($runId, 'Agent', ToolType::Agent, 'Read the tests');
        $this->useTool($runId, 'mcp__journal__agents_dispatch', ToolType::Journal);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    /**
     * @param  class-string<Driver>  $driver
     * @param  string  $toolName
     * @param  list<array<string, mixed>>  $finishes  what the driver sends once the tool failed
     */
    #[TestWith([StreamJsonDriver::class, self::DELETE, [self::CLAUDE_FAILURE]])]
    #[TestWith([StreamJsonDriver::class, self::DELETE, [self::CLAUDE_FAILURE, self::CLAUDE_FINISH]])]
    #[TestWith([StreamJsonDriver::class, self::DELETE, [self::CLAUDE_FINISH, self::CLAUDE_FAILURE]])]
    #[TestWith([StreamJsonDriver::class, 'Read', [self::CLAUDE_FAILURE]])]
    #[TestWith([AppServerDriver::class, self::DELETE, [self::CODEX_FAILURE]])]
    public function test_a_tool_that_failed_says_so_on_its_line_and_opens_with_what_it_answered(
        string $driver,
        string $toolName,
        array $finishes,
    ): void {
        $runId = $this->startChatRun($this->current()->actor(), $this->chatId, driver: $driver);
        $hooks = $this->app->make(AccountProviderRegistry::class)->hooksOfDriver($driver);
        $request = ['tool_name' => $toolName, 'tool_use_id' => 'toolu_9', 'tool_input' => ['file_path' => 'notes.txt']];

        $this->dispatch(
            new RecordHookCallCommand(
                $runId,
                $hooks->callOf(['hook_event_name' => 'PreToolUse', ...$request]),
                HookResponse::neutral(),
            ),
        );

        $this->assertNotContains($this->failedWord(), $this->detailsOnPage());

        foreach ($finishes as $finish) {
            $call = $hooks->callOf([...$request, ...$finish]);

            $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
        }

        $this->assertSame($this->failedWord(), $this->detailsOnPage()[0]);

        $mark = ChatMark::query()->inInbox($this->chatId)->sole();
        $dialog = DialogReferenceData::forRecord(MarkDialog::class, $mark->id);

        $this->assertDialog("/chats/{$this->chatId}", $dialog, fn (AssertableInertia $read) => $read
            ->where('dialog.output', str_contains(?, 'Only its maker deletes it.')));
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
     * The details the page of the chat shows beside its one step, the first on the line.
     *
     * @return list<string>
     */
    private function detailsOnPage(): array
    {
        $details = $this->get(route('chats.show', $this->chatId))->inertiaProps('entries.items.0.details');

        return array_column($details, 'value');
    }

    /**
     * The word beside a step that failed.
     */
    private function failedWord(): string
    {
        return $this->app->make(ToolLabelReader::class)->failedWord();
    }
}
