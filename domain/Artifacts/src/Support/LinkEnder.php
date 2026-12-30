<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Domains\ModelQuery;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Generator;

/**
 * Ends links in bulk, with the frozen copies they showed.
 */
final readonly class LinkEnder
{
    /**
     * How many links one round reads, far above the most a journal has open.
     */
    private const int ROUND_LIMIT = 500;

    /**
     * Ends the open links of the query and lets go of their copies, with the jobs that remove the folders.
     *
     * @param  ModelQuery<ArtifactLink>  $links
     * @param  LinkEndReason  $reason
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function end(ModelQuery $links, LinkEndReason $reason): Generator
    {
        $artifactIds = $links->open()->limit(self::ROUND_LIMIT)->textsOf('artifact_id');

        if ($artifactIds === []) {
            return;
        }

        yield from $this->discard(ArtifactLink::endAll($artifactIds, $reason));
    }

    /**
     * Lets go of the reviews the actor has open that no link shows.
     *
     * @param  string  $actorId
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function discardReviewsOf(string $actorId): Generator
    {
        $releaseIds = ArtifactRelease::query()->where('reviewer_actor_id', $actorId)->unshown()
            ->limit(self::ROUND_LIMIT)->textsOf('id');

        yield from $this->discard($releaseIds);
    }

    /**
     * Lets go of every review that no link shows.
     *
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function discardReviews(): Generator
    {
        yield from $this->discard(ArtifactRelease::query()->unshown()->limit(self::ROUND_LIMIT)->textsOf('id'));
    }

    /**
     * Deletes the copies, with the jobs that remove their folders once that is committed.
     *
     * @param  list<string>  $releaseIds
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function discard(array $releaseIds): Generator
    {
        if ($releaseIds === []) {
            return;
        }

        ArtifactRelease::query()->whereKey($releaseIds)->delete();

        foreach ($releaseIds as $releaseId) {
            yield new RemoveReleaseFolder($releaseId);
        }
    }
}
