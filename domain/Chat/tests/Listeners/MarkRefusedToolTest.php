<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Events\HookCallRefused;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkRefusedTool;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Override;
use PhpOption\None;
use PhpOption\Some;

#[ListenerTest(MarkRefusedTool::class)]
final class MarkRefusedToolTest extends EngineTestCase
{
    private string $chatId;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    private const string REASON = 'Your profile does not allow the shell.';

    private const string NEW_WORD = 'Denied';

    public function test_the_mark_of_a_refused_call_says_so_and_why(): void
    {
        $actorId = $this->actor()->getKey();
        $events = $this->app->make(Dispatcher::class);

        $events->dispatch(new HookCalled('run', $actorId, "inbox:{$this->chatId}", 'PreToolUse', 'Bash', None::create(), new Some('ls'), new Some('toolu_3'), None::create(), None::create()));

        $events->dispatch(new HookCallRefused('run', $actorId, "inbox:{$this->chatId}", new Some('toolu_3'), self::REASON));

        $mark = ChatMark::query()->ofToolCall('toolu_3')->firstOrFail();

        $this->assertSame(__('chat.mark.refusal_label'), $mark->text());
        $this->assertSame(['ls', self::REASON], array_column($mark->details->toArray(), 'value'));
    }

    public function test_a_refusal_keeps_its_meaning_when_its_word_changes(): void
    {
        $actorId = $this->actor()->getKey();
        $events = $this->app->make(Dispatcher::class);

        $events->dispatch(new HookCalled('run', $actorId, "inbox:{$this->chatId}", 'PreToolUse', 'Bash', None::create(), new Some('ls'), new Some('toolu_4'), None::create(), None::create()));
        $events->dispatch(new HookCallRefused('run', $actorId, "inbox:{$this->chatId}", new Some('toolu_4'), self::REASON));

        $this->app->make('translator')->setLoaded(['*' => ['chat' => ['en' => ['mark.refusal_label' => self::NEW_WORD]]]]);

        $mark = ChatMark::query()->ofToolCall('toolu_4')->firstOrFail();

        $this->assertTrue($mark->isRefused());
        $this->assertTrue($mark->usedTool()->isEmpty());
        $this->assertSame(self::NEW_WORD, $mark->text());
    }

    public function test_a_refused_stop_changes_no_mark(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new HookCallRefused('run', $actorId, "inbox:{$this->chatId}", None::create(), self::REASON));

        $this->assertDatabaseCount('chat_marks', 0);
    }
}
