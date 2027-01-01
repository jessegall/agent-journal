<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\TurnLock;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\WaitingStartFailer;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Fails each start in a chat that no worker took for two minutes, so the chat comes back with Try again.
 */
#[RunEvery(1)]
final class FailEachLostStart implements BusMessage, ShouldQueue
{
    /**
     * How long a start may stand still without a worker, in seconds.
     */
    private const int LOST_AFTER_SECONDS = 120;

    /**
     * Fails the starts that are lost now, and shows of those whose turn stands in line that they wait for a place.
     */
    public function handle(
        WaitingStartFailer $failer,
        TurnLock $lock,
        TurnQueue $turns,
        CommandBus $commands,
        AgentRunnerResolver $runners,
    ): void {
        $still = AgentStart::query()->unchangedFor(self::LOST_AFTER_SECONDS)->inPartsById()
            ->reject(self::isPreparing(...))
            ->collect();

        if ($still->isEmpty()) {
            return;
        }

        $isLineBusy = $turns->isLineBusy();
        $failure = StartFailureData::from(['reason' => __('agents.starts.failure.not_taken')]);

        foreach ($still->chunk(QueryLimit::RECORD_LIMIT) as $part) {
            // No worker takes the start of an agent that runs in a place of its own: its own time to begin ends it.
            $claimed = $runners->claimedAmong($part->pluck('actor_id')->values()->all());

            $unclaimed = $part->reject(
                static fn (AgentStart $start): bool => in_array($start->actor_id, $claimed, true),
            );

            foreach ($unclaimed as $start) {
                if ($lock->isTaken($start->actor_id)) {
                    continue;
                }

                if ($isLineBusy && $start->isToBegin()) {
                    $observation = StartObservation::running([StartStep::WaitForPlace], $start->cause);

                    $commands->dispatch(new RecordAgentStartCommand($start->actor_id, $start->inbox_id, $observation));

                    continue;
                }

                $failer->fail($start, $failure);
            }
        }
    }

    /**
     * Whether the start waits for a folder or an image, whose event wakes it.
     */
    private static function isPreparing(AgentStart $start): bool
    {
        return array_any(
            $start->stepsThatAre(StartStepStatus::Running),
            static fn (StartStep $step): bool => $step->isPreparation() && $step->isNot(StartStep::WaitForPlace),
        );
    }
}
