<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Events\DriverRunCutOff;
use Domain\Chat\Listeners\MarkCutOffRun;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(MarkCutOffRun::class)]
final class MarkCutOffRunTest extends EngineTestCase
{
    use SeedsToolCalls;

    private string $chatId;

    private Actor $user;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->user])->id;
    }

    public function test_a_turn_that_goes_on_after_it_was_cut_off_draws_one_restarted_mark(): void
    {
        $runId = $this->startChatRun($this->user, $this->chatId);

        $this->raiseCutOff($runId, isToGoOn: true);
        $this->raiseCutOff($runId, isToGoOn: true);

        $this->assertDatabaseCount('chat_marks', 1);

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $this->chatId,
            'mark_key' => MarkRegistry::RESTARTED,
            'occurrence' => "restarted/{$runId}",
        ]);
    }

    public function test_an_agent_that_does_not_go_on_draws_no_mark(): void
    {
        $this->raiseCutOff($this->startChatRun($this->user, $this->chatId), isToGoOn: false);

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }

    /**
     * Raises that the run of the user's chat was cut off.
     */
    private function raiseCutOff(string $runId, bool $isToGoOn): void
    {
        $event = new DriverRunCutOff($runId, $this->user->actorId(), "inbox:{$this->chatId}", $isToGoOn);

        $this->app->make(Dispatcher::class)->dispatch($event);
    }
}
