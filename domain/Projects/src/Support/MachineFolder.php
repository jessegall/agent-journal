<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectFolderAgent;
use Domain\Projects\Models\ProjectLink;
use Illuminate\Support\Sleep;

/**
 * Runs the commands of an agent in the folder on the user's machine it works in.
 */
final readonly class MachineFolder
{
    /**
     * The time before the status of a command is read again, in milliseconds.
     */
    private const int POLL_MILLISECONDS = 250;

    /**
     * How often one tool call reads the status: for twenty seconds.
     */
    private const int ATTEMPTS_LIMIT = 80;

    public function __construct(private FolderWorkQueue $queue) {}

    /**
     * Runs the command with the text as its input, and waits a while for its end.
     *
     * @param  Actor  $actor
     * @param  string  $command
     * @param  Option<string>  $input
     * @return FolderWorkData
     */
    public function run(Actor $actor, string $command, Option $input = new None()): FolderWorkData
    {
        $keyDigest = $this->keyDigestOf($actor);
        $workId = $this->queue->add($keyDigest, $actor->actorId(), $command, $input);

        return $this->waitFor($keyDigest, $workId);
    }

    /**
     * The agent's command as it is after another while; refused when it is not the agent's.
     */
    public function follow(Actor $actor, string $workId): FolderWorkData
    {
        $keyDigest = $this->keyDigestOf($actor);

        $this->queue->find($keyDigest, $workId)
            ->filter(static fn (FolderWorkData $work): bool => $work->actorId === $actor->actorId())
            ->getOrThrow(ProjectRefused::unknownFolderWork());

        return $this->waitFor($keyDigest, $workId);
    }

    /**
     * Marks the agent's command to be ended.
     */
    public function stop(Actor $actor, string $workId): void
    {
        $this->queue->stop($this->keyDigestOf($actor), $workId);
    }

    /**
     * What the command printed so far; none while it printed nothing.
     *
     * @param  FolderWorkData  $work
     * @return Option<string>
     */
    public function outputOf(FolderWorkData $work): Option
    {
        return $this->queue->outputOf($work->id)->map(mb_scrub(...));
    }

    /**
     * Waits for the end of the command until it came or the time of one call is over.
     */
    private function waitFor(string $keyDigest, string $workId): FolderWorkData
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS_LIMIT; $attempt++) {
            $work = $this->workOf($keyDigest, $workId);

            if ($work->isOver()) {
                return $work;
            }

            Sleep::for(self::POLL_MILLISECONDS)->milliseconds();
        }

        return $this->workOf($keyDigest, $workId);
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
