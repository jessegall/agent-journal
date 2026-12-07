<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Commands\WatchUnwatchedTurns\WatchUnwatchedTurnsCommand;
use App\Agents\Jobs\WatchTurn;
use App\Bus\Enums\CommandEntry;
use App\Drivers\Commands\ReserveContainerStart\ReserveContainerStartCommand;
use App\Sessions\Data\TurnRequest;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The schedule queues a watch again for each running turn in a container whose watch stopped a minute or more ago;
 * a turn that runs in no container yet is left alone.
 */
#[TestsCommand(WatchUnwatchedTurnsCommand::class)]
final class WatchUnwatchedTurnsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_running_turn_whose_watch_stopped_is_watched_again(): void
    {
        Queue::fake();
        $request = $this->runningTurn();
        $this->travel(2)->minutes();
        Queue::fake();

        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn watch', new WatchUnwatchedTurnsCommand());

        Queue::assertPushed(WatchTurn::class, fn (WatchTurn $watch) => $watch->turnId === $request->id);
    }

    public function test_a_turn_in_no_container_is_not_watched(): void
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartTurnCommand(TurnRequest::forSession($session, 'Go on.', [])));
        $this->travel(2)->minutes();

        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn watch', new WatchUnwatchedTurnsCommand());

        Queue::assertNotPushed(WatchTurn::class);
    }

    /**
     * A turn of the agent's session that runs in its confirmed container.
     */
    private function runningTurn(): TurnRequest
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request));
        $digest = hash('sha256', 'descriptor');

        $this->journal->withSessionDriverLock($session, function () use ($request, $digest): void {
            $sessionId = $request->sessionId;
            $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new ReserveContainerStartCommand($sessionId, $request->id, $digest),
            );
            $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new BindAgentContainerCommand($sessionId, $request->id, 'container'),
            );
            $this->journal->runAtTrustedEntry(
                CommandEntry::DriverWorker,
                'turn start',
                new ConfirmTurnStartCommand($sessionId, $request->id, 'container'),
            );
        });

        return $request;
    }
}
