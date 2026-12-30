<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\SensitiveToolReader;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\GitMove;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\GitMoveType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Support\ProcessMentions;
use App\Engine\States\Enums\HookType;

/**
 * What the commands that record hook calls share: each call is written down on its run once, with the process it starts
 * and the files it changed.
 */
abstract readonly class HookCallRecordHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private DriverRegistry $drivers,
        private SensitiveToolReader $sensitiveTools,
        private RunWorkReader $work,
        private ShellLineReader $lines,
    ) {}

    /**
     * Records the hook call on the run and gives it back; one that is recorded already is given back as it is.
     */
    protected function record(DriverRun $run, HookCall $call, HookResponse $response): DriverRunHookCall
    {
        foreach ($call->hookId->filter($run->hasHookCall(...)) as $recordedId) {
            return $run->getHookCall($recordedId);
        }

        return $this->recordNew($run, $call, $response);
    }

    /**
     * Records the hook call with the files the run's driver says it changed and the native child that did. A shell
     * command it lets through becomes a process only while the run works and nobody requested it to stop, and a
     * terminal's driver that ends its session ends the run when it says so.
     */
    protected function recordNew(DriverRun $run, HookCall $call, HookResponse $response): DriverRunHookCall
    {
        $hookCall = $run->listen(new ObservedHookCall($call, $response, $this->sensitiveTools->isSensitive($call)));
        $shells = $hookCall->startedShell($call)->filter($run->isActive(...));

        foreach ($shells as $shell) {
            Process::create($this->actors->actorOf($run->actor_id), $run, CreateProcessData::of($hookCall->id, $shell));
        }

        $changes = $this->changesOf($run, $call);
        $gitMove = $this->gitMoveOf($call, $changes);

        $run->recordFileChanges($changes, $hookCall->native_key, $gitMove);

        if ($this->isEndedBy($run, $call)) {
            $run->end();
        }

        return $hookCall;
    }

    /**
     * Notes on the processes of the run's agent that the calls name them, with one query and none when no call names
     * anything.
     *
     * @param  DriverRun  $run
     * @param  list<HookCall>  $calls
     */
    protected function noteLooks(DriverRun $run, array $calls): void
    {
        $mentions = ProcessMentions::ofCalls($calls);

        if ($mentions === []) {
            return;
        }

        $ids = array_merge(...array_column($mentions, 'ids'));
        $numbers = array_merge(...array_column($mentions, 'numbers'));

        $processes = Process::query()->forActorId($run->actor_id)->underReviewNamedBy($ids, $numbers)->get();

        foreach ($processes as $process) {
            foreach ($mentions as $mention) {
                if ($mention->names($process)) {
                    $process->lookAt($mention->at);
                }
            }
        }
    }

    /**
     * Whether the call ends the run of a terminal, as its driver says what ends one.
     */
    private function isEndedBy(DriverRun $run, HookCall $call): bool
    {
        if (! $run->type->is(DriverRunType::Terminal) || ! $call->isOf(HookType::SessionEnded)) {
            return false;
        }

        if ($call->isSessionSwitch()) {
            return false;
        }

        return match ($run->driver::lifetime()) {
            RunLifetime::Turn => false,
            RunLifetime::Session => true,
            RunLifetime::Work => ! $this->work->hasWorkLeft($run),
        };
    }

    /**
     * The Git command that brought in what the shell call changed; none for any other change.
     *
     * @param  HookCall  $call
     * @param  RecordFileChangesData  $changes
     * @return Option<GitMove>
     */
    private function gitMoveOf(HookCall $call, RecordFileChangesData $changes): Option
    {
        $command = $call->shellCall->map(static fn (ShellCall $shell): string => $shell->command);

        return $changes->call->flatMap($this->moveOfCall(?, $command));
    }

    /**
     * The files the hook call changed, as the file watcher of the run's driver reads them.
     *
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @return RecordFileChangesData
     */
    private function changesOf(DriverRun $run, HookCall $call): RecordFileChangesData
    {
        $changes = $this->drivers->fileWatcherFor($run->driver)->changesOf($call);
        $shellCall = $changes !== [] && $call->toolType === ToolType::Shell ? $call->toolUseId() : new None();

        return RecordFileChangesData::new($changes, $shellCall);
    }

    /**
     * The Git move the command makes, noted for the call.
     *
     * @param  string  $id
     * @param  Option<string>  $command
     * @return Option<GitMove>
     */
    private function moveOfCall(string $id, Option $command = new None()): Option
    {
        return $command
            ->flatMap(GitMoveReader::read($this->lines, ?))
            ->map(self::moveFor(?, $id));
    }

    /**
     * The move of the type made by the call.
     */
    private static function moveFor(GitMoveType $type, string $id): GitMove
    {
        return new GitMove($type, $id);
    }
}
