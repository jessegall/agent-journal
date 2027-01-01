<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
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
use Illuminate\Support\Collection;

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
        $due = AgentStart::query()->due()->limit(self::ROUND_LIMIT)->get();
        $reasons = self::reasonsFor($due);

        $failed = $due->filter(static fn (AgentStart $start): bool => (bool) $commands->dispatch(
            new FailLateStartCommand($start->id, $reasons[$start->id]),
        ));

        if ($failed->isEmpty()) {
            return;
        }

        $claiming = $runners->claimingRunnersOf($failed->pluck('actor_id')->values()->all());
        $unclaimed = $failed->reject(static fn (AgentStart $start): bool => isset($claiming[$start->actor_id]));

        foreach ($failed->diff($unclaimed) as $start) {
            $claiming[$start->actor_id]->endLateStart($start->actor_id, $reasons[$start->id]);
        }

        if ($unclaimed->isEmpty()) {
            return;
        }

        $openRuns = self::openRunsOf($runs, $unclaimed);

        foreach ($unclaimed as $start) {
            $subject = InboxSubject::of($start->inbox_id);

            $ofStart = $openRuns->first(
                static fn (DriverRunContract $run): bool => $run->actorId === $start->actor_id
                    && $run->subject === $subject,
            );

            foreach (Option::fromValue($ofStart) as $run) {
                $commands->dispatch(new EndDriverRunCommand($run->id, hasFailed: true));
            }

            $failer->fail($start->refresh(), StartFailureData::from(['reason' => $reasons[$start->id]]));

            // The one container of an agent stays while a turn of it runs for another chat.
            if ($runs->findFirst(DriverRunFilters::byActors($start->actor_id)->open())->isEmpty()) {
                $launcher->stopAgentContainer($start->actor_id);
            }
        }
    }

    /**
     * The open runs about the inboxes of the starts, of their agents, the newest first.
     *
     * @param  DriverRunStore  $runs
     * @param  Collection<int, AgentStart>  $starts
     * @return Collection<string, covariant DriverRunContract>
     */
    private static function openRunsOf(DriverRunStore $runs, Collection $starts): Collection
    {
        $actorIds = $starts->pluck('actor_id')->values()->all();
        $subjects = $starts->map(static fn (AgentStart $start): string => InboxSubject::of($start->inbox_id));

        return $runs->findMany(DriverRunFilters::byActors($actorIds)->forSubjects($subjects->values()->all())->open());
    }

    /**
     * Why each start failed, by its id: that it did not start in time. A start without any step is from before this
     * round, and says why its messages waited already.
     *
     * @param  Collection<int, AgentStart>  $starts
     * @return array<string, string>
     */
    private static function reasonsFor(Collection $starts): array
    {
        $unrecorded = $starts->filter(static fn (AgentStart $start): bool => $start->steps->items() === []);
        $waiting = self::waitingFor($unrecorded);
        $minutes = ['minutes' => AgentStart::MINUTES_TO_BEGIN];
        $reasons = [];

        foreach ($starts as $start) {
            $newest = $waiting->first(
                static fn (TurnDelivery $delivery): bool => $delivery->actor_id === $start->actor_id
                    && $delivery->inbox_id === $start->inbox_id,
            );

            $reasons[$start->id] = Option::fromValue($newest)
                ->flatMap(static fn (TurnDelivery $delivery): Option => $delivery->reason)
                ->map(static fn (string $reason): string => __('agents.starts.failure.too_slow_after', [
                    ...$minutes,
                    'reason' => $reason,
                ]))
                ->getOrElse(__('agents.starts.failure.too_slow', $minutes));
        }

        return $reasons;
    }

    /**
     * The deliveries that wait for the agents of the starts, the newest first; none, and no query, without a start.
     *
     * @param  Collection<int, AgentStart>  $starts
     * @return Collection<int, TurnDelivery>
     */
    private static function waitingFor(Collection $starts): Collection
    {
        if ($starts->isEmpty()) {
            return new Collection();
        }

        $actorIds = $starts->pluck('actor_id')->values()->all();

        return TurnDelivery::query()->forActorIds($actorIds)->waiting()->latest('id')->get();
    }
}
