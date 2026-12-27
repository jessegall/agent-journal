<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Listeners\MarkFailedRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkFailedRequest::class)]
final class MarkFailedRequestTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    private const string REASON = 'Only its maker deletes it.';

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([AppServerDriver::class])]
    #[TestWith([TerminalDriver::class])]
    public function test_a_codex_patch_failure_is_shown_from_its_recorded_output(string $driver): void
    {
        $actor = $this->actor();
        $chatId = $this->openInbox('Talk', [$actor])->id;
        $runId = $this->startChatRun($actor, $chatId, driver: $driver);
        $hooks = $this->app->make(AccountProviderRegistry::class)->hooksOfDriver($driver);
        $answer = HookResponse::neutral();
        $request = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'apply_patch',
            'tool_use_id' => 'call_fixture',
        ]);
        $this->dispatch(new RecordHookCallCommand($runId, $request, $answer));

        $reader = base_path('app/Drivers/Codex/resources/context-usage.jq');
        $recording = base_path('tests/Recordings/Drivers/codex-failed-patch-rollout.jsonl');
        $facts = Process::run(['jq', '-sc', '-f', $reader, $recording])->throw()->output();
        $facts = json_decode($facts ?: '{}', true, flags: JSON_THROW_ON_ERROR);
        $failures = $facts['toolFailures'] ?? [];
        $this->assertSame(['call_fixture'], array_column($failures, 'callId'));
        $stop = $hooks->callOf([
            'hook_event_name' => 'Stop',
            'journal_tool_failures' => $failures,
        ]);

        $this->dispatch(new RecordHookCallCommand($runId, $stop, $answer));
        $this->dispatch(new RecordHookCallCommand($runId, $stop, $answer));

        $mark = ChatMark::query()->inInbox($chatId)->sole();
        $runs = $this->app->make(DriverRunStore::class);
        $result = $mark->toolCallIn($runs)->get();
        $failed = $this->app->make(ToolLabelReader::class)->failedWord();
        $diagnostic = 'Failed to read file to update /projects/current/missing-fixture.txt';

        $this->assertSame([$failed], array_column($mark->details->toArray(), 'value'));
        $this->assertStringContainsString($diagnostic, $result->output->get());
    }

    public function test_a_refused_request_says_failed_and_opens_with_the_reason_when_the_driver_sends_no_end(): void
    {
        $actor = $this->actor();
        $chatId = $this->openInbox('Talk', [$actor])->id;
        $runId = $this->startChatRun($actor, $chatId, driver: AppServerDriver::class);
        $hooks = $this->app->make(AccountProviderRegistry::class)->hooksOfDriver(AppServerDriver::class);

        $request = $hooks->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'mcp__journal__documents_delete',
            'tool_use_id' => 'exec-9',
        ]);

        $this->dispatch(new RecordHookCallCommand($runId, $request, HookResponse::neutral()));

        $this->assertSame([], ChatMark::query()->inInbox($chatId)->sole()->details->toArray());

        $origin = new RunOrigin($runId, $actor->actorId(), InboxSubject::of($chatId));

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused('documents_delete', $origin, self::REASON));

        $mark = ChatMark::query()->inInbox($chatId)->sole();
        $dialog = DialogReferenceData::forRecord(MarkDialog::class, $mark->id);
        $failed = $this->app->make(ToolLabelReader::class)->failedWord();

        $this->assertSame([$failed], array_column($mark->details->toArray(), 'value'));
        $this->assertDialog("/chats/{$chatId}", $dialog, fn (AssertableInertia $read) => $read
            ->where('dialog.output', str_contains(?, self::REASON)));
    }
}
