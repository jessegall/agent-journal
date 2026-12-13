<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkRefusedTool;
use Domain\Chat\Models\ChatMark;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Some;

#[Tests(MarkRefusedTool::class)]
final class MarkRefusedToolTest extends EngineTestCase
{
    private const string INBOX = 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string REASON = 'Your profile does not allow the shell.';

    public function test_the_mark_of_a_refused_call_says_so_and_why(): void
    {
        $actorId = $this->actor()->getKey();
        $events = $this->app->make(Dispatcher::class);

        $events->dispatch(new HookCalled('run', $actorId, self::INBOX, 'PreToolUse', 'Bash', None::create(), new Some('ls'), new Some('toolu_3'), None::create(), None::create()));

        $events->dispatch(new HookCallRefused('run', $actorId, self::INBOX, new Some('toolu_3'), self::REASON));

        $mark = ChatMark::query()->ofToolCall('toolu_3')->firstOrFail();

        $this->assertSame(__('chat.mark.refusal_label'), $mark->text());
        $this->assertSame(['ls', self::REASON], array_column($mark->details->toArray(), 'value'));
    }

    public function test_a_refused_stop_changes_no_mark(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new HookCallRefused('run', $actorId, self::INBOX, None::create(), self::REASON));

        $this->assertDatabaseCount('chat_marks', 0);
    }
}
