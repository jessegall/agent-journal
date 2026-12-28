<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\GitFolder;
use Illuminate\Contracts\Cache\Repository;

/**
 * Reads the newest commit of a repository the journal keeps. Agents that start together share one question to its remote.
 */
final readonly class NewestCommitReader
{
    /**
     * How long, in seconds, a commit counts as the newest for the agents that start after the one that asked.
     */
    private const int SHARED_SECONDS = 15;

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

        foreach ($start->commit->filter(static fn (): bool => ! $start->isRemoteUnread) as $commit) {
            $this->cache->put($key, $commit, self::SHARED_SECONDS);
        }

        return $start;
    }

    /**
     * Moves the repository to its newest commit, unless that was done for another agent a moment ago; whether its remote
     * could not be read.
     *
     * @param  GitFolder  $repository
     * @param  string  $storageId  where the journal keeps the repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  none for a project without one
     * @return bool
     */
    public function moveToNewest(
        GitFolder $repository,
        string $storageId,
        string $actorId,
        Option $remote = new None(),
    ): bool {
        $key = "projects.moved-to-newest:{$storageId}";

        if ($this->cache->has($key)) {
            return false;
        }

        $start = $this->git->forward($repository, $actorId, $remote);

        if (! $start->isRemoteUnread) {
            $this->cache->put($key, true, self::SHARED_SECONDS);
        }

        return $start->isRemoteUnread;
    }
}
