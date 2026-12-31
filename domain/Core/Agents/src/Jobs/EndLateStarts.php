<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Commands\FailLateStart\FailLateStartCommand;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\WaitingStartFailer;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends each start that did not come to its prompt in time: it fails with the reason, its run and its program or
 * container end, and its messages wait.
 */
#[RunEvery(1)]
final class EndLateStarts implements BusMessage, ShouldQueue
{
    /**
     * The most starts one round ends.
     */
    private const int ROUND_LIMIT = 50;

    /**
     * Ends the starts that are due now; one query on an index, and nothing more while none is.
     */
    public function handle(
        CommandBus $commands,
        DriverRunStore $runs,
        WaitingStartFailer $failer,
        AgentRunnerResolver $runners,
        DriverLauncher $launcher,
    ): void {
        foreach (AgentStart::query()->due()->limit(self::ROUND_LIMIT)->get() as $start) {
            $reason = self::reasonFor($start);

            if (! $commands->dispatch(new FailLateStartCommand($start->id, $reason))) {
                continue;
            }

            foreach ($runners->claimingRunnerOf($start->actor_id) as $runner) {
                $runner->endLateStart($start->actor_id, $reason);

                continue 2;
            }

            $ofStart = InboxSubject::runsOf($start->actor_id, $start->inbox_id)->open();

            foreach ($runs->findFirst($ofStart) as $run) {
                $commands->dispatch(new EndDriverRunCommand($run->id, hasFailed: true));
            }

            $failer->fail($start->refresh(), StartFailureData::from(['reason' => $reason]));

            // The one container of an agent stays while a turn of it runs for another chat.
            if ($runs->findFirst(DriverRunFilters::byActors($start->actor_id)->open())->isEmpty()) {
                $launcher->stopAgentContainer($start->actor_id);
            }
        }
    }

    /**
     * That it did not start in time. A start without any step is from before this round, and says why its messages
     * waited already.
     */
    private static function reasonFor(AgentStart $start): string
    {
        $waiting = TurnDelivery::query()->forActorId($start->actor_id)->inInbox($start->inbox_id)->waiting();
        $isUnrecorded = $start->steps->items() === [];

        $earlier = Option::fromValue($waiting->latest('id')->first())
            ->filter(static fn (): bool => $isUnrecorded)
            ->flatMap(static fn (TurnDelivery $delivery): Option => $delivery->reason);

        $minutes = ['minutes' => AgentStart::MINUTES_TO_BEGIN];

        return $earlier
            ->map(static fn (string $reason): string => __('agents.starts.failure.too_slow_after', [
                ...$minutes,
                'reason' => $reason,
            ]))
            ->getOrElse(__('agents.starts.failure.too_slow', $minutes));
    }
}
