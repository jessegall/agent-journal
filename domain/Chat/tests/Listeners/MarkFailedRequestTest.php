<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Data\DialogReferenceData;
use App\Mcp\Events\ToolRefused;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Listeners\MarkFailedRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(MarkFailedRequest::class)]
final class MarkFailedRequestTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    private const string REASON = 'Only its maker deletes it.';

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
