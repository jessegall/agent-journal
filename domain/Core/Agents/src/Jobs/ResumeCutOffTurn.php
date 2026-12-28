<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Turns\CutOffTurnRunner;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;

/**
 * Goes on with a turn that was cut off, in the same conversation. It stands in the line once, however long it waits for a
 * place there.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1), UniqueFor(self::UNIQUE_SECONDS)]
final class ResumeCutOffTurn implements BusMessage, ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /**
     * How long, in seconds, one that was lost with its line holds back the next one.
     */
    private const int UNIQUE_SECONDS = 3600;

    public function __construct(public readonly string $runId) {}

    /**
     * Each run that was cut off has its own place in the line.
     */
    public function uniqueId(): string
    {
        return $this->runId;
    }

    /**
     * Runs the turn once the agent has no other; nothing when the agent went on in a turn that started meanwhile.
     */
    public function handle(TurnQueue $turns, CutOffTurnRunner $runner, DriverRunStore $runs): void
    {
        $filters = DriverRunFilters::toGoOn()->only($this->runId);

        foreach ($runs->findFirst($filters) as $run) {
            $turns->run($run->actorId, $this, static function () use ($runner, $runs, $filters): void {
                $runs->findFirst($filters)->forAll($runner->goOn(...));
            });
        }
    }
}
