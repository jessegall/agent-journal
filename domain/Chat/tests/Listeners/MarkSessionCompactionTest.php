<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Options\None;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\PreparedStartRegistry;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkSessionCompaction;
use Domain\Chat\Support\MarkRegistry;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;

#[ListenerTest(MarkSessionCompaction::class)]
final class MarkSessionCompactionTest extends EngineTestCase
{
    /**
     * The id of the hook call of the session start.
     */
    private const string HOOK_ID = '01M9MCQ7XKAE84GJKJ86Z3DTE1';

    public function test_a_start_after_a_compaction_draws_the_compaction_line_in_the_chat_of_its_run(): void
    {
        $chatId = $this->chat();
        $origin = $this->keptStart($chatId, true);

        $this->app->make(Dispatcher::class)->dispatch(new SessionReplyPrepared($origin, self::HOOK_ID));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'mark_key' => MarkRegistry::COMPACT,
        ]);
    }

    public function test_a_start_that_follows_no_compaction_draws_no_compaction_line(): void
    {
        $chatId = $this->chat();
        $origin = $this->keptStart($chatId, false);

        $this->app->make(Dispatcher::class)->dispatch(new SessionReplyPrepared($origin, self::HOOK_ID));

        $this->assertDatabaseMissing('chat_marks', ['mark_key' => MarkRegistry::COMPACT]);
    }

    /**
     * A chat of the signed-in actor, by its id.
     */
    private function chat(): string
    {
        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    /**
     * Keeps a prepared session start of a run of the signed-in actor in the chat, as the hook request does, and gives
     * where the start came from.
     */
    private function keptStart(string $chatId, bool $isAfterCompaction): RunOrigin
    {
        $run = $this->workInRun($this->current()->actor(), $chatId);
        $origin = RunOrigin::of($run);

        $this->app->make(PreparedStartRegistry::class)->keep($origin, self::HOOK_ID, None::create(), $isAfterCompaction);

        return $origin;
    }
}
