<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Listeners\MarkStoppedRun;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkStoppedRun::class)]
final class MarkStoppedRunTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    private string $chatId;

    private Actor $user;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->chatId = $this->openInbox('Talk', [$this->user])->id;
    }

    public function test_a_chat_run_requested_to_stop_draws_a_stopped_mark(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $actorId = $this->user->actorId();
        $runId = $this->startChatRun($this->user, $this->chatId);

        $this->app->make(Dispatcher::class)->dispatch(
            new DriverRunStopRequested($runId, $actorId, "inbox:{$this->chatId}"),
        );

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $this->chatId,
            'mark_key' => ToolMarkReader::STOPPED,
            'occurrence' => "stopped/{$runId}",
        ]);
    }

    public function test_a_second_stop_of_the_same_run_draws_no_second_mark(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $actorId = $this->user->actorId();
        $runId = $this->startChatRun($this->user, $this->chatId);
        $events = $this->app->make(Dispatcher::class);

        $events->dispatch(new DriverRunStopRequested($runId, $actorId, "inbox:{$this->chatId}"));
        $events->dispatch(new DriverRunStopRequested($runId, $actorId, "inbox:{$this->chatId}"));

        $actual = DB::table('chat_marks')
            ->where('inbox_id', $this->chatId)
            ->where('mark_key', ToolMarkReader::STOPPED)
            ->count();

        $this->assertSame(
            1,
            $actual,
        );
    }

    public function test_each_turn_of_a_terminal_that_is_stopped_draws_a_mark_of_its_own(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $events = $this->app->make(Dispatcher::class);
        $runId = $this->startChatRun($this->user, $this->chatId);

        foreach (['turn-1', 'turn-1', 'turn-2'] as $turnId) {
            $events->dispatch(
                new DriverRunStopRequested(
                    $runId,
                    $this->user->actorId(),
                    "inbox:{$this->chatId}",
                    turnId: new Some($turnId),
                ),
            );
        }

        $occurrences = DB::table('chat_marks')
            ->where('inbox_id', $this->chatId)
            ->where('mark_key', ToolMarkReader::STOPPED)
            ->orderBy('occurrence')
            ->pluck('occurrence')
            ->all();

        $this->assertSame(['stopped/turn-1', 'stopped/turn-2'], $occurrences);
    }

    public function test_a_stop_of_a_run_the_journal_does_not_know_draws_no_mark(): void
    {
        $actorId = $this->user->actorId();

        $stop = new DriverRunStopRequested('run', $actorId, "inbox:{$this->chatId}");

        $this->assertThrows(
            fn (): mixed => $this->app->make(Dispatcher::class)->dispatch($stop),
            ChatMarkRefused::class,
        );

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $this->chatId]);
    }
}
