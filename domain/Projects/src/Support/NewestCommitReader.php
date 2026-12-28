<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Dto\CheckoutSettings;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\GitFolder;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Sleep;

/**
 * Reads the newest commit of a repository the journal keeps. Agents that start together share one question to its remote.
 */
final readonly class NewestCommitReader
{
    /**
     * How long, in seconds, a commit counts as the newest for the agents that start after the one that asked.
     */
    private const int SHARED_SECONDS = 15;

    /**
     * How long, in seconds, a repository that was moved counts as the newest, which is longer than agents that were started
     * together take to get there.
     */
    private const int MOVED_SECONDS = 60;

    /**
     * How long, in seconds, a move may take before another agent does it.
     */
    private const int MOVING_SECONDS = 120;

    /**
     * How often an agent looks whether the move of another is done, in milliseconds.
     */
    private const int LOOK_MILLISECONDS = 250;

    public function __construct(private CheckoutGitRunner $git, private Repository $cache) {}

    /**
     * The newest commit of the branch the repository stands on at its remote, as the agent may read it.
     *
     * @param  GitFolder  $repository
     * @param  string  $storageId  where the journal keeps the repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  none for a project without one
     * @return CheckoutStart
     */
    public function newestOf(
        GitFolder $repository,
        string $storageId,
        string $actorId,
        Option $remote = new None(),
    ): CheckoutStart {
        $key = "projects.newest-commit:{$storageId}";

        foreach (Option::fromValue($this->cache->get($key)) as $commit) {
            return CheckoutStart::atCommit($commit);
        }

        $start = $this->git->newestOf($repository, $actorId, $remote);

        if ($start->isRemoteUnread) {
            return $start;
        }

        foreach ($start->commit as $commit) {
            $this->cache->put($key, $commit, self::SHARED_SECONDS);
        }

        return $start;
    }

    /**
     * Moves the repository to its newest commit and gives where it stands then, with the Git settings its readers share when
     * those are given. Agents that start together share one move: while one of them moves it, the others wait in the worker of
     * their own start.
     *
     * @param  GitFolder  $repository
     * @param  string  $storageId  where the journal keeps the repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  none for a project without one
     * @param  Option<CheckoutSettings>  $settings  none for an agent that writes, which has settings of its own
     * @return CheckoutStart
     */
    public function moveToNewest(
        GitFolder $repository,
        string $storageId,
        string $actorId,
        Option $remote = new None(),
        Option $settings = new None(),
    ): CheckoutStart {
        $use = $settings->isDefined() ? 'readers' : 'writers';
        $key = "projects.moved-to-newest:{$storageId}:{$use}";
        $moving = "{$key}:moving";

        if (! $this->cache->has($key) && ! $this->cache->add($moving, true, self::MOVING_SECONDS)) {
            Sleep::for(self::LOOK_MILLISECONDS)->milliseconds()->while(fn (): bool => $this->cache->has($moving));
        }

        foreach (Option::fromValue($this->cache->get($key)) as [$commit, $branch, $hasSettings]) {
            return new CheckoutStart(Option::fromValue($commit), Option::fromValue($branch), hasSettings: $hasSettings);
        }

        try {
            $moved = $this->git->forward($repository, $actorId, $remote);
            $hasSettings = $settings->map($this->git->layOutSettings($repository, ?))->getOrElse(false);
            $start = $moved->withSettings($hasSettings);

            if (! $start->isRemoteUnread) {
                $known = [$start->commit->getOrElse(null), $start->branch->getOrElse(null), $hasSettings];

                $this->cache->put($key, $known, self::MOVED_SECONDS);
            }

            return $start;
        } finally {
            $this->cache->forget($moving);
        }
    }
}
