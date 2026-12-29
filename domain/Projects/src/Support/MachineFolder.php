<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Support\WaitingRequests;
use Domain\Projects\Contracts\ChecksFolderCommand;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectFolderAgent;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Container\Attributes\Scoped;

/**
 * Runs the commands of an agent in the folder on the user's machine it works in.
 */
#[Scoped]
final readonly class MachineFolder
{
    /**
     * How long one tool call waits for the end of a command.
     */
    private const int CALL_SECONDS = 20;

    public function __construct(
        private Journal $journal,
        private FolderWorkQueue $queue,
        private WaitingRequests $waiting,
    ) {}

    /**
     * Runs the command with the text as its input, and waits a while for its end; none, and nothing is started, when so
     * many requests wait that this one may not.
     *
     * @param  Actor  $actor
     * @param  string  $command
     * @param  Option<string>  $input
     * @return Option<FolderWorkData>
     */
    public function run(Actor $actor, string $command, Option $input = new None()): Option
    {
        $keyDigest = $this->keyDigestOf($actor);

        return $this->waiting->run(fn (): FolderWorkData => $this->endOf(
            $keyDigest,
            $this->added($keyDigest, $actor, $command, $input)->id,
        ));
    }

    /**
     * Hands the command to the machine with the text as its input, and gives it back at once.
     *
     * @param  Actor  $actor
     * @param  string  $command
     * @param  Option<string>  $input
     * @return FolderWorkData
     */
    public function start(Actor $actor, string $command, Option $input = new None()): FolderWorkData
    {
        return $this->added($this->keyDigestOf($actor), $actor, $command, $input);
    }

    /**
     * Hands a command the agent wrote itself to the machine, and gives it back at once; refused when the rules for what
     * the agent may run do not allow it.
     */
    public function startOwnCommand(Actor $actor, string $command): FolderWorkData
    {
        foreach ($this->journal->extensions()->implementing(ChecksFolderCommand::class)->make() as $rules) {
            foreach ($rules->refusalOf($actor->actorId(), $command) as $reason) {
                throw ProjectRefused::commandNotAllowed($reason);
            }
        }

        return $this->start($actor, $command);
    }

    /**
     * The agent's command as it is after another while; refused when it is not the agent's.
     */
    public function follow(Actor $actor, string $workId): FolderWorkData
    {
        $keyDigest = $this->keyDigestOf($actor);

        $this->assertStartedBy($actor, $keyDigest, $workId);

        return $this->waitFor($keyDigest, $workId);
    }

    /**
     * Marks the agent's command to be ended; refused when it is not the agent's.
     */
    public function stop(Actor $actor, string $workId): FolderWorkData
    {
        $keyDigest = $this->keyDigestOf($actor);

        $this->assertStartedBy($actor, $keyDigest, $workId);

        $this->queue->stop($keyDigest, $workId);

        return $this->workOf($keyDigest, $workId);
    }

    /**
     * Takes the agent's command back when no machine has started it, and gives it as it is then.
     */
    public function withdraw(Actor $actor, string $workId): FolderWorkData
    {
        $keyDigest = $this->keyDigestOf($actor);

        $this->queue->withdraw($keyDigest, $workId);

        return $this->workOf($keyDigest, $workId);
    }

    /**
     * What became of the command as an agent reads it, with what it printed.
     *
     * @param  FolderWorkData  $work
     * @return array{id: string, status: string, exit_code?: int, output?: string, note?: string}
     */
    public function reportOf(FolderWorkData $work): array
    {
        $exitCode = $work->exitCode->map(static fn (int $code): array => ['exit_code' => $code]);
        $output = $this->outputOf($work)->map(static fn (string $text): array => ['output' => $text]);

        $note = Option::when($work->isGitTamed, ['note' => __('projects.mcp.tools.folder_run.git_tamed')]);

        return [
            'id' => $work->id,
            'status' => $work->status->value,
            ...$exitCode->getOrElse([]),
            ...$output->getOrElse([]),
            ...$note->getOrElse([]),
        ];
    }

    /**
     * What the command printed so far; none while it printed nothing.
     *
     * @param  FolderWorkData  $work
     * @return Option<string>
     */
    public function outputOf(FolderWorkData $work): Option
    {
        return $this->queue->outputOf($work->id);
    }

    /**
     * Puts the command in the queue of the machine with the key, and gives it back.
     *
     * @param  string  $keyDigest
     * @param  Actor  $actor
     * @param  string  $command
     * @param  Option<string>  $input
     * @return FolderWorkData
     */
    private function added(string $keyDigest, Actor $actor, string $command, Option $input = new None()): FolderWorkData
    {
        return $this->workOf($keyDigest, $this->queue->add($keyDigest, $actor->actorId(), $command, $input));
    }

    /**
     * Refuses a command that is not the agent's as one that is not there.
     */
    private function assertStartedBy(Actor $actor, string $keyDigest, string $workId): void
    {
        $this->queue->find($keyDigest, $workId)
            ->filter(static fn (FolderWorkData $work): bool => $work->actorId === $actor->actorId())
            ->getOrThrow(ProjectRefused::unknownFolderWork());
    }

    /**
     * Waits for the end of the command until it came or the time of one call is over; gives it as it is now when so many
     * requests wait that this one may not.
     */
    private function waitFor(string $keyDigest, string $workId): FolderWorkData
    {
        return $this->waiting->run(fn (): FolderWorkData => $this->endOf($keyDigest, $workId))
            ->getOrCall(fn (): FolderWorkData => $this->workOf($keyDigest, $workId));
    }

    /**
     * The command once it ended, or as it is after the time one call waits.
     */
    private function endOf(string $keyDigest, string $workId): FolderWorkData
    {
        return $this->queue->follow($keyDigest, $workId, self::CALL_SECONDS)
            ->getOrThrow(ProjectRefused::unknownFolderWork());
    }

    /**
     * The command as it is now.
     */
    private function workOf(string $keyDigest, string $workId): FolderWorkData
    {
        return $this->queue->find($keyDigest, $workId)->getOrThrow(ProjectRefused::unknownFolderWork());
    }

    /**
     * The hash of the key of the machine whose folder the agent works in.
     */
    private function keyDigestOf(Actor $actor): string
    {
        return ProjectFolderAgent::queryUnder(Project::query())
            ->forActor($actor)
            ->option()
            ->flatMap(static fn (ProjectFolderAgent $agent): Option => $agent->root->findLink())
            ->flatMap(static fn (ProjectLink $link): Option => $link->agents_key_digest)
            ->getOrThrow(ProjectRefused::folderAgentsNotAllowed());
    }
}
