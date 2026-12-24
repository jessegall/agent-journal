<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Contracts\RunParticipantSource;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\States\Enums\HookType;

/**
 * Finds out whose work a call is that came in with the token of a run: that of the agent itself, or that of a subagent
 * its driver started. The driver names the subagent in its hooks, and names the allowed hook in each request to a tool
 * of the journal; nothing else counts as proof.
 */
final readonly class CallerResolver
{
    /**
     * The most commands that run at once one look goes through.
     */
    private const int COMMANDS_LIMIT = 50;

    public function __construct(private Journal $journal, private CommandBus $commands) {}

    /**
     * The run the hook call belongs to; none for a tool of a subagent that has no agent.
     *
     * @param  DriverRun  $host  the run whose token brought the call
     * @param  HookCall  $call
     * @return Option<DriverRun>
     */
    public function runOfHook(DriverRun $host, HookCall $call): Option
    {
        $subagents = RunSubagents::of($host);

        foreach ($subagents->reportIn($call) as $seen) {
            return new Some($this->runOfReport($host, $seen));
        }

        foreach ($subagents->atWorkIn($call) as $seen) {
            return $this->runOfTool($host, $call, $seen);
        }

        return new Some($host);
    }

    /**
     * The run whose agent makes the request to a tool of the journal: the one whose hook call for that tool was let
     * through and did not finish yet. A request that names no hook call the journal knows is the agent's own while no
     * subagent works in its driver, and nobody's otherwise.
     *
     * @param  DriverRun  $host  the run whose token brought the request
     * @param  string  $tool  the name of the tool, without the prefix of the driver
     * @param  array<string, mixed>  $meta  what the driver sent beside the request
     * @return Option<DriverRun>
     */
    public function runOfRequest(DriverRun $host, string $tool, array $meta): Option
    {
        foreach ($host->toolCallIdOf($meta) as $driverCallId) {
            $requests = self::requestsOf($host, $driverCallId);

            if ($requests->clone()->exists()) {
                return $requests->forJournalTool($tool)->stillRunning()->with('root')->option()
                    ->map(static fn (DriverRunHookCall $call): DriverRun => $call->root)
                    ->filterNot(static fn (DriverRun $run): bool => $run->is_ended);
            }
        }

        return Option::when(! $host->hasSubagentAtWork(), $host);
    }

    /**
     * The run whose shell tool runs the command now, as the driver's shell asks for its line without saying whose it
     * is. None when agents of the same driver run the same words at once. A command nobody is known to run is the
     * agent's own.
     *
     * @param  DriverRun  $host  the run whose token brought the request
     * @param  string  $command
     * @return Option<DriverRun>
     */
    public function runOfCommand(DriverRun $host, string $command): Option
    {
        $runs = DriverRunHookCall::queryUnder(DriverRun::query()->inHostRun($host->id)->notEnded())
            ->toolRequestsNewestFirst()
            ->forToolTypes([ToolType::Shell])
            ->stillRunning()
            ->limit(self::COMMANDS_LIMIT)
            ->with('root')
            ->get()
            ->filter(static fn (DriverRunHookCall $call): bool => $call->shellCommand()->select($command)->isDefined())
            ->map(static fn (DriverRunHookCall $call): DriverRun => $call->root)
            ->unique('id');

        if ($runs->isEmpty()) {
            return new Some($host);
        }

        return Option::when($runs->count() === 1, $runs->first());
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
     * The run that keeps the start and stop of the subagent: that of the agent that started it. A driver does not say
     * who that was, so it is the only one whose request for a subagent waits, and else the agent of the driver.
     */
    private function runOfReport(DriverRun $host, NativeSubagentData $seen): DriverRun
    {
        foreach ($this->runOfStart($host, $seen->key) as $run) {
            return $run;
        }

        $givers = DriverRun::query()->inHostRun($host->id)->notEnded()->get()
            ->filter(static fn (DriverRun $run): bool => $run->hasLaunchWaiting());

        if ($seen->isStarted && $givers->count() === 1) {
            return $givers->firstOrFail();
        }

        return $host;
    }

    /**
     * The run that kept the newest start of the subagent.
     *
     * @param  DriverRun  $host
     * @param  string  $key
     * @return Option<DriverRun>
     */
    private function runOfStart(DriverRun $host, string $key): Option
    {
        return DriverRunHookCall::queryUnder(DriverRun::query()->inHostRun($host->id))
            ->newestOfSubagents([$key], HookType::SubagentStarted)
            ->with('root')
            ->option()
            ->map(static fn (DriverRunHookCall $start): DriverRun => $start->root);
    }

    /**
     * The run of the subagent that uses the tool: the one that requested it, for a finish that comes late, and else the
     * one it has open now.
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
     * The hook calls that asked for the tool call, in the run or in those of the subagents of its driver.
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
     * The run of the subagent, opened for it; none when it has no agent.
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
