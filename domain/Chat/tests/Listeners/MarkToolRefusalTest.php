<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalTool;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Listeners\MarkToolRefusal;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkToolRefusal::class)]
final class MarkToolRefusalTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsToolCalls;

    /**
     * A tool whose request shows no line, as the message it writes stands in the chat.
     */
    private const string WRITE_MESSAGE = 'messages_create';

    /**
     * A tool whose line shows at its request.
     */
    private const string LIST_PLANS = 'plans_index';

    /**
     * The reason the tool was refused.
     */
    private const string REASON = 'The body field is required.';

    public function test_a_refused_tool_whose_request_shows_its_own_line_writes_nothing_more(): void
    {
        $chatId = $this->chat();
        $origin = $this->originIn($chatId);

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused(self::LIST_PLANS, $origin, self::REASON));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chatId]);
    }

    public function test_a_refused_tool_that_shows_only_its_result_reads_as_its_tool_and_opens_with_the_reason(): void
    {
        $actor = $this->actor();
        $chatId = $this->openInbox('Talk', [$actor])->id;
        $runId = $this->startChatRun($actor, $chatId, driver: StreamJsonDriver::class);
        $hooks = $this->app->make(AccountProviderRegistry::class)->hooksOfDriver(StreamJsonDriver::class);
        $toolName = JournalTool::hookNameOf(self::WRITE_MESSAGE);

        $request = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $toolName,
            'tool_use_id' => 'call-1',
            'tool_input' => ['to' => 'nobody'],
        ]);

        $this->dispatch(new RecordHookCallCommand($runId, $request, HookResponse::neutral()));

        $origin = new RunOrigin($runId, $actor->actorId(), InboxSubject::of($chatId));

        $event = new ToolRefused(self::WRITE_MESSAGE, $origin, self::REASON);
        $send = fn () => $this->app->make(Dispatcher::class)->dispatch($event);
        $queries = $this->queriesOn('inboxes', $send);

        $this->assertCount(1, $queries, implode("\n", $queries));

        $mark = ChatMark::query()->inInbox($chatId)->sole();
        $summary = $this->app->make(MarkSummary::class);
        $refusal = __('chat.mark_summary.request_refused');

        $this->assertSame('Create a message', $summary->title($mark->text(), $mark->calledTool()));
        $this->assertSame([$refusal], array_column($mark->details->toArray(), 'value'));

        $failed = UpdateChatMarkData::new(MarkDetailType::Failure->value, 'Failed');
        $both = $this->dispatch(new UpdateChatMarkCommand($mark->id, $failed));

        $this->assertCount(2, $both->details);
        $this->assertSame([$refusal], array_column($summary->publicDetails($both), 'value'));

        $dialog = DialogReferenceData::forRecord(MarkDialog::class, $mark->id);

        $this->assertDialog("/chats/{$chatId}", $dialog, fn (AssertableInertia $read) => $read
            ->where('dialog.output', str_contains(?, self::REASON)));
    }

    public function test_a_refusal_of_a_run_whose_chat_is_gone_writes_nothing(): void
    {
        $this->actor();

        $origin = $this->originIn((string) Str::ulid());

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused(self::WRITE_MESSAGE, $origin, self::REASON));

        $this->assertDatabaseCount('chat_marks', 0);
    }

    /**
     * A chat of the signed-in actor, by its id.
     */
    private function chat(): string
    {
        return $this->openInbox('Talk', [$this->actor()])->id;
    }

    /**
     * Where a run of the signed-in actor in the chat comes from.
     */
    private function originIn(string $chatId): RunOrigin
    {
        return $this->workInRun($this->current()->actor(), $chatId)->origin();
    }
}
