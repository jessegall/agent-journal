<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\TurnLock;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\OwnerInboxReader;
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
        OwnerInboxReader $ownerInboxes,
        CommandBus $commands,
    ): void {
        $isLineBusy = $turns->isLineBusy();
        $failure = StartFailureData::from(['reason' => __('agents.starts.failure.not_taken')]);

        foreach (AgentStart::query()->withStatus(AgentStartStatus::Running)->get() as $start) {
            if (! self::standsStill($start) || $lock->isTaken($start->actor_id)) {
                continue;
            }

            if ($isLineBusy && $start->isToBegin()) {
                $observation = StartObservation::running([StartStep::WaitForPlace], $start->cause);

                $commands->dispatch(new RecordAgentStartCommand($start->actor_id, $start->inbox_id, $observation));

                continue;
            }

            if ($ownerInboxes->isOwnerIn($start->inbox_id, $start->actor_id)) {
                $failer->fail($start, $failure);
            }
        }
    }

    /**
     * Whether nothing changed on the start for too long, while it waits for no folder or image, whose event wakes it.
     */
    private static function standsStill(AgentStart $start): bool
    {
        $isPreparing = array_any(
            $start->stepsThatAre(StartStepStatus::Running),
            static fn (StartStep $step): bool => $step->isPreparation() && $step->isNot(StartStep::WaitForPlace),
        );

        return ! $isPreparing && $start->updated_at?->diffInSeconds() >= self::LOST_AFTER_SECONDS;
    }
}
