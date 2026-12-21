<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Listeners\MarkPanic;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(MarkPanic::class)]
final class MarkPanicTest extends EngineTestCase
{
    use SeedsToolCalls;

    /**
     * The id the journal saved the call under.
     */
    private const string HOOK_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE1';

    public function test_a_panic_stands_in_the_chat_with_its_reason(): void
    {
        $chatId = $this->dispatchCall(new Some('every tool is refused'));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'mark_key' => MarkRegistry::PANIC,
            'preview' => 'every tool is refused',
            'is_inline' => true,
        ]);
    }

    public function test_any_other_call_writes_no_panic(): void
    {
        $this->dispatchCall(new None());

        $this->assertDatabaseMissing('chat_marks', ['mark_key' => MarkRegistry::PANIC]);
    }

    /**
     * Dispatches a shell call of a chat's run that starts a panic for the reason, and gives the chat's id.
     *
     * @param  Option<string>  $reason
     * @return string
     */
    private function dispatchCall(Option $reason): string
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;
        $runId = $this->startChatRun($user, $chatId);

        $this->app->make(Dispatcher::class)->dispatch(
            new HookCalled(
                $runId,
                $user->actorId(),
                "inbox:{$chatId}",
                'PreToolUse',
                hookId: self::HOOK_ID,
                decision: HookDecision::Neutral,
                wasStopped: false,
                isAfterCompaction: false,
                panicReason: $reason,
            ),
        );

        return $chatId;
    }
}
