<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Dto\LeftCommand;
use App\Engine\Shell\LeftCommandLog;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Domain\Terminals\Dto\ComposeProject;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Ulid;

/**
 * Writes a line in the system log for each command that was over while something of it still ran: which one, how old it
 * was and whose. The containers of an agent that no longer uses them get one too, as does a command without an owner.
 */
#[Scoped]
final readonly class SweepLog
{
    public function __construct(
        private ShellSegmentReader $segments,
        private ProcessReader $processes,
        private ActorNameReader $names,
        private LeftCommandLog $leftCommands,
        private Repository $cache,
        private LoggerInterface $log,
        private DriverRunStore $runs,
    ) {}

    /**
     * Writes the lines of the commands whose programs were ended.
     *
     * @param  list<string>  $commandIds
     */
    public function record(array $commandIds): void
    {
        foreach ($commandIds as $commandId) {
            $minutes = (int) now()->diffInMinutes(Ulid::fromString($commandId)->getDateTime(), absolute: true);
            $agent = $this->segments->actorOf($commandId)->map($this->names->nameOf(...))->getOrElse(__('terminals.sweep_log.record.get_or_else'));

            $text = $this->segments->segment($commandId)
                ->map(static fn (ShellSegmentTime $segment): string => $segment->text)
                ->orElse($this->processes->commandOf($commandId))
                ->getOrElse('');

            $this->log->warning("Ended what a command of {$agent} left running, {$minutes} minutes after it started.", [
                'command' => $text,
                'id' => $commandId,
            ]);
        }
    }

    /**
     * Writes a line for each command without an owner, once a day, as nothing ends what runs of it.
     *
     * @param  list<string>  $commandIds
     */
    public function recordUnowned(array $commandIds): void
    {
        foreach ($commandIds as $commandId) {
            if (! $this->cache->add("unowned-command:{$commandId}", true, now()->addDay())) {
                continue;
            }

            $hours = (int) now()->diffInHours(Ulid::fromString($commandId)->getDateTime(), absolute: true);

            $this->log->warning("Something runs for {$hours} hours of a command the journal does not know.", [
                'id' => $commandId,
            ]);
        }
    }

    /**
     * Writes a line for the command that was ended in a container of the agent of the run.
     *
     * @param  string  $runId
     * @param  Option<LeftCommand>  $command
     */
    public function recordLeft(string $runId, Option $command): void
    {
        foreach ($this->runs->findById($runId) as $run) {
            $command->forAll($this->leftCommands->record($run->actorId, ?));
        }
    }

    /**
     * Writes that a project of Docker Compose still runs from the copy of an agent, and that nothing uses it.
     */
    public function recordUnusedProject(ComposeProject $project, string $agentActorId): void
    {
        $agent = $this->names->nameOf($agentActorId);

        $this->log->warning("The compose project {$project->name} of {$agent} runs and nothing uses it.", [
            'project' => $project->name,
            'branch' => $project->branch,
        ]);
    }

    /**
     * Writes which containers an agent no longer uses were stopped, and which were removed with its copy.
     *
     * @param  string  $runId
     * @param  list<string>  $stopped
     * @param  list<string>  $removed
     */
    public function recordContainers(string $runId, array $stopped, array $removed): void
    {
        $this->log->warning("Cleared containers {$this->agentOf($runId)} no longer uses.", [
            'stopped' => $stopped,
            'removed' => $removed,
            'run' => $runId,
        ]);
    }

    /**
     * Writes that the copy of a child agent was removed, and where its loose files are kept for a while.
     *
     * @param  string  $branch
     * @param  string  $agentActorId
     * @param  Option<string>  $changesFile
     */
    public function recordRemovedCopy(string $branch, string $agentActorId, Option $changesFile = new None()): void
    {
        $agent = $this->names->nameOf($agentActorId);

        $this->log->info("Removed the copy of {$agent} with its branch.", [
            'branch' => $branch,
            'loose files' => $changesFile->getOrElse('none'),
        ]);
    }

    /**
     * Writes that the copy a user started a chat in was removed, as all it held is in another place.
     */
    public function recordRemovedFolder(string $folder): void
    {
        $this->log->info('Removed a copy of a project no chat works in any more.', ['folder' => $folder]);
    }

    /**
     * The name of the agent of the run.
     */
    private function agentOf(string $runId): string
    {
        return $this->runs->findById($runId)
            ->map(fn (DriverRunContract $run): string => $this->names->nameOf($run->actorId))
            ->getOrElse(__('terminals.sweep_log.agent_of.get_or_else'));
    }
}
