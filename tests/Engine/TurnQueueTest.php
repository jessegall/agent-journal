<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Sessions\TurnLock;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnQueue::class)]
final class TurnQueueTest extends EngineTestCase
{
    private const string AGENT = '01JACTORAAAAAAAAAAAAAAAAAA';

    private const string SECOND_AGENT = '01JACTORBBBBBBBBBBBBBBBBBB';

    public function test_a_turn_runs_while_the_agent_has_none_running_and_lets_the_next_one_in(): void
    {
        $turns = [];

        $this->runTurn(function () use (&$turns): void {
            $turns[] = $this->lockOfAnotherWorker()->isTaken(self::AGENT);
        });

        $this->assertSame([true], $turns);
        $this->assertFalse($this->lockOfAnotherWorker()->isTaken(self::AGENT));
    }

    public function test_a_turn_of_an_agent_at_work_waits_and_one_of_another_agent_does_not(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $lock = $this->lockOfAnotherWorker();

        $lock->hasTaken(self::AGENT);

        $turns = [];

        $this->runTurn(function () use (&$turns): void {
            $turns[] = self::AGENT;
        });

        $this->runTurn(function () use (&$turns): void {
            $turns[] = self::SECOND_AGENT;
        }, self::SECOND_AGENT);

        $lock->release(self::AGENT);

        $this->assertSame([self::SECOND_AGENT], $turns);
        Queue::assertPushed(ReplyToMessage::class, 1);
    }

    public function test_a_turn_that_fails_lets_the_next_one_in(): void
    {
        $this->assertThrows(
            fn () => $this->runTurn(static fn () => throw new RuntimeException()),
            RuntimeException::class,
        );

        $this->assertFalse($this->lockOfAnotherWorker()->isTaken(self::AGENT));
    }

    private function runTurn(callable $turn, string $actorId = self::AGENT): void
    {
        $job = new ReplyToMessage($actorId, '01JINBOXAAAAAAAAAAAAAAAAAA', '01JMESSAGEAAAAAAAAAAAAAAAA');

        $this->app->make(TurnQueue::class)->run($actorId, $job, $turn(...));
    }

    private function lockOfAnotherWorker(): TurnLock
    {
        config(['database.connections.worker' => config('database.connections.'.config('database.default'))]);

        return new TurnLock(DB::connection('worker'));
    }
}
