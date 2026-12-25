<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Turns\CutOffTurnRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * Goes on with a turn that was cut off, in the same conversation.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ResumeCutOffTurn implements BusMessage, ShouldQueue
{
    public function __construct(public string $runId) {}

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
