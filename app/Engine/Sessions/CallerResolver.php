<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Contracts\RunParticipantSource;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Subagents\RunSubagents;
use App\Engine\States\Enums\HookType;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds out whose work a call is that came in with the token of a run: that of the agent itself, or that of a native
 * agent its driver started. The driver names the native agent in its hooks, and names the allowed hook in each request
 * to a tool of the journal; nothing else counts as proof.
 */
#[Scoped]
final readonly class CallerResolver
{
    /**
     * How many waiting hooks are looked at for the one of a call.
     */
    private const int MOST_WAITING = 50;

    public function __construct(
        private Journal $journal,
        private CommandBus $commands,
        private HookEventLog $events,
    ) {}

    /**
     * The run the hook call belongs to; none for a tool of a native agent the journal does not know.
     *
     * @param  DriverRun  $host  the run whose token brought the call
     * @param  HookCall  $call
     * @return Option<DriverRun>
     */
    public function runOfHook(DriverRun $host, HookCall $call): Option
    {
        $natives = RunSubagents::of($host);

        foreach ($natives->reportIn($call) as $seen) {
            return new Some($this->runOfReport($host, $seen));
        }

        foreach ($natives->atWorkIn($call) as $seen) {
            return $this->runOfTool($host, $call, $seen);
        }

        return new Some($host);
    }

    /**
     * The run whose agent makes the request to a tool of the journal: the one whose hook call for that tool was let
     * through and did not finish yet. A request that names no hook call the journal knows is the agent's own while no
     * native agent works in its driver, and nobody's otherwise.
     *
     * @param  DriverRun  $host  the run whose token brought the request
     * @param  string  $tool  the name of the tool, without the prefix of the driver
     * @param  array<string, mixed>  $meta  what the driver sent beside the request
     * @return Option<DriverRun>
     */
    public function runOfRequest(DriverRun $host, string $tool, array $meta): Option
    {
        foreach ($host->toolCallIdOf($meta) as $driverCallId) {
            // The hook came a moment before the request, so most often it still waits.
            foreach ($this->waitingRequestOf($host, $driverCallId) as $call) {
                return $this->runOfHook($host, $call);
            }

            $requests = self::requestsOf($host, $driverCallId);

            // Asked first: a hook that is written down between the two questions is then found by the second one, and
            // never taken for a call that finished.
            $isKnown = $requests->clone()->exists();

            foreach ($requests->clone()->forJournalTool($tool)->stillRunning()->with('root')->option() as $call) {
                return new Some($call->root)->filterNot(static fn (DriverRun $run): bool => $run->is_ended);
            }

            if ($isKnown) {
                return new None();
            }
        }

        return Option::when(! $host->hasNativeAtWork(), $host);
    }

    /**
     * The hook call that asked for the tool call, when it was answered and still waits to be recorded.
     *
     * @param  DriverRun  $host
     * @param  string  $driverCallId
     * @return Option<HookCall>
     */
    private function waitingRequestOf(DriverRun $host, string $driverCallId): Option
    {
        foreach ($this->events->newestOf($host->actor_id, $host->id, self::MOST_WAITING) as $event) {
            $call = $host->hooks()->callOf($event->payload, $host->working_folder);

            if ($call->isOf(HookType::ToolRequested) && $call->toolUseId()->select($driverCallId)->isDefined()) {
                return new Some($call);
            }
        }

        return new None();
    }

    /**
     * The run that made the tool call; the one whose token brought the report when the journal does not know the call.
     *
     * @param  DriverRun  $host
     * @param  Option<string>  $driverCallId
     * @return DriverRun
     */
    public function runOfCall(DriverRun $host, Option $driverCallId): DriverRun
    {
        return $driverCallId
            ->flatMap(static fn (string $id): Option => self::requestsOf($host, $id)->with('root')->option())
            ->map(static fn (DriverRunHookCall $call): DriverRun => $call->root)
            ->getOrElse($host);
    }

    /**
     * The run that keeps the start and stop of the native agent: that of the agent that started it. A driver does not
     * say who that was, so it is the only one whose request for a native agent waits, and else the agent of the driver.
     */
    private function runOfReport(DriverRun $host, NativeSubagentData $seen): DriverRun
    {
        foreach ($this->runOfStart($host, $seen->key) as $run) {
            return $run;
        }

        $givers = DriverRun::query()->inHostRun($host->id)->notEnded()->get()
            ->filter(static fn (DriverRun $run): bool => $run->turn()->hasLaunchWaiting());

        if ($seen->isStarted && $givers->count() === 1) {
            return $givers->firstOrFail();
        }

        return $host;
    }

    /**
     * The run that kept the newest start of the native agent.
     *
     * @param  DriverRun  $host
     * @param  string  $key
     * @return Option<DriverRun>
     */
    private function runOfStart(DriverRun $host, string $key): Option
    {
        return DriverRunHookCall::queryUnder(DriverRun::query()->inHostRun($host->id))
            ->newestOfNatives([$key], HookType::NativeStarted)
            ->with('root')
            ->option()
            ->map(static fn (DriverRunHookCall $start): DriverRun => $start->root);
    }

    /**
     * The run of the native agent that uses the tool: the one that requested it, for a finish that comes late, and else
     * the one it has open now.
     *
     * @param  DriverRun  $host
     * @param  HookCall  $call
     * @param  NativeSubagentData  $seen
     * @return Option<DriverRun>
     */
    private function runOfTool(DriverRun $host, HookCall $call, NativeSubagentData $seen): Option
    {
        if ($call->isOf(HookType::ToolFinished)) {
            $request = $call->toolUseId()
                ->flatMap(static fn (string $id): Option => self::requestsOf($host, $id)->with('root')->option());

            foreach ($request as $found) {
                return new Some($found->root);
            }
        }

        foreach (DriverRun::query()->openOfNative($seen->key)->option() as $open) {
            return new Some($open);
        }

        return $this->openedRunOf($host, $call, $seen);
    }

    /**
     * The hook calls that asked for the tool call, in the run or in those of the native agents of its driver.
     *
     * @param  DriverRun  $host
     * @param  string  $driverCallId
     * @return ModelQuery<DriverRunHookCall>
     */
    private static function requestsOf(DriverRun $host, string $driverCallId): ModelQuery
    {
        return DriverRunHookCall::queryUnder(DriverRun::query()->inHostRun($host->id))
            ->withDriverCallIds([$driverCallId])
            ->where('event', HookType::ToolRequested->value);
    }

    /**
     * The run of the native agent, opened for it; none when the journal does not know the agent.
     *
     * @param  DriverRun  $host
     * @param  HookCall  $call
     * @param  NativeSubagentData  $seen
     * @return Option<DriverRun>
     */
    private function openedRunOf(DriverRun $host, HookCall $call, NativeSubagentData $seen): Option
    {
        $giver = $this->runOfReport($host, $seen);
        $child = RunSubagents::of($giver)->atWorkIn($call)->getOrElse($seen);

        foreach ($this->journal->extensions()->implementing(RunParticipantSource::class)->make() as $source) {
            foreach ($source->participantOf($giver, $child) as $participant) {
                $opened = $this->commands->dispatch(new OpenObservedRunCommand(
                    $participant->actorId,
                    $host->id,
                    $participant->recordId,
                    $child->key,
                ));

                return DriverRun::query()->whereKey($opened->id)->option();
            }
        }

        return new None();
    }
}
