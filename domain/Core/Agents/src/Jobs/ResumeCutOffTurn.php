<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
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
    public function handle(TurnQueue $turns, CutOffTurnRunner $runner): void
    {
        foreach ($this->run() as $run) {
            $turns->run($run->actor_id, $this, function () use ($runner): void {
                $this->run()->forAll($runner->goOn(...));
            });
        }
    }

    /**
     * The run that was cut off, while its agent still has to go on.
     *
     * @return Option<DriverRun>
     */
    private function run(): Option
    {
        return DriverRun::query()->toGoOn()->whereKey($this->runId)->option();
    }
}
