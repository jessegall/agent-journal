<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Override;

#[ListenerTest(MarkStoppedRun::class)]
final class MarkStoppedRunTest extends EngineTestCase
{
    private string $chatId;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;
    }

    public function test_a_chat_run_requested_to_stop_draws_a_stopped_mark(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(Dispatcher::class)->dispatch(new DriverRunStopRequested('run', $actorId, "inbox:{$this->chatId}"));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => $this->chatId, 'type' => 'stopped']);
    }

    public function test_a_second_stop_of_the_same_run_draws_no_second_mark(): void
    {
        $actorId = $this->actor()->getKey();
        $events = $this->app->make(Dispatcher::class);

        $events->dispatch(new DriverRunStopRequested('run', $actorId, "inbox:{$this->chatId}"));
        $events->dispatch(new DriverRunStopRequested('run', $actorId, "inbox:{$this->chatId}"));

        $this->assertSame(1, DB::table('chat_marks')->where('inbox_id', $this->chatId)->where('type', 'stopped')->count());
    }
}
