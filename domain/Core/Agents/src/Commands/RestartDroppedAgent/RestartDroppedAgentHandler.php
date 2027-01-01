<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RestartDroppedAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Data\NextLookData;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Core\Agents\Events\AgentRestarted;
use Domain\Core\Agents\Events\GoalRestartGivenUp;
use Domain\Core\Agents\Jobs\GiveUpDroppedAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentRestart;
use Domain\Core\Agents\Support\AgentWorkReader;
use Domain\Core\Agents\Support\RestartableAgentReader;
use Generator;

#[Handles(RestartDroppedAgentCommand::class)]
final readonly class RestartDroppedAgentHandler extends CommandHandler
{
    public function __construct(
        private RestartableAgentReader $agents,
        private AgentWorkReader $work,
        private DriverRunStore $runs,
        private AccountChooser $chooser,
    ) {}

    /**
     * Starts the agent again, unless it runs, was stopped, has no work left or its account cannot take a turn.
     *
     * @param  RestartDroppedAgentCommand  $command
     * @return Generator<int, BusMessage>
     */
    public function handle(RestartDroppedAgentCommand $command): Generator
    {
        foreach (AgentRestart::query()->forActorId($command->actorId)->option() as $restart) {
            if (! $restart->claimDue()) {
                return;
            }

            // It runs again already, so the end of that run says how it went.
            if ($this->runs->findFirst(DriverRunFilters::byActors($command->actorId)->open())->isDefined()) {
                return;
            }

            $agent = $this->agents->agentOf($command->actorId);
            $works = $this->work->loudWorkOf($command->actorId);

            if ($works === [] || $this->isStopped($command->actorId) || $agent->filter($this->canWork(...))->isEmpty()) {
                $restart->delete();

                return;
            }

            $pauses = $this->pausesOf($works);

            // Nothing can start it now, such as while its start still waits for its machine: that is no try.
            if (! $this->agents->canStartNow($command->actorId)) {
                $restart->postpone(self::lookAfter($pauses, $restart->tries));

                return;
            }

            if ($restart->tries >= count($pauses)) {
                $restart->giveUp();

                yield new GiveUpDroppedAgent($command->actorId, $restart->tries);

                foreach ($works as $work) {
                    if ($work->isGoal) {
                        yield new GoalRestartGivenUp($work->record);
                    }
                }

                return;
            }

            $restart->startTry(self::lookAfter($pauses, $restart->tries + 1));

            $records = array_map(static fn (OpenWork $work): RecordReference => $work->record, $works);
            $words = implode(' ', array_map(static fn (OpenWork $work): string => $work->words, $works));

            yield new AgentRestarted($command->actorId, $records, $words, $restart->run_id, $restart->tries);
        }
    }

    /**
     * The next look after the pause of the try, or of the last one when they are all made.
     *
     * @param  list<int>  $pauses
     * @param  int  $try
     * @return NextLookData
     */
    private static function lookAfter(array $pauses, int $try): NextLookData
    {
        $seconds = $pauses[min($try, count($pauses) - 1)];

        return NextLookData::from(['dueAt' => now()->addSeconds($seconds)->toIso8601String()]);
    }

    /**
     * The pauses of the work that gives the most tries.
     *
     * @param  list<OpenWork>  $works
     * @return list<int>
     */
    private function pausesOf(array $works): array
    {
        $pauses = array_map(static fn (OpenWork $work): array => $work->rule->pauses, $works);

        usort($pauses, static fn (array $one, array $other): int => count($other) <=> count($one));

        return $pauses[0];
    }

    /**
     * Whether its account can take a turn; a used up limit starts it again in its own time.
     */
    private function canWork(Agent $agent): bool
    {
        return $agent->presentAccount()
            ->map(fn ($account): bool => $this->chooser->canTakeTurn($account->asResource()))
            ->getOrElse(false);
    }

    /**
     * Whether someone stopped its newest run.
     */
    private function isStopped(string $actorId): bool
    {
        return $this->runs->findFirst(DriverRunFilters::newestOfActors([$actorId]))
            ->filter(static fn (DriverRunContract $run): bool => $run->isStopRequested)
            ->isDefined();
    }
}
