<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Exceptions\CrossOwnerReadRefused;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Sequences\Models\SequenceRun;
use Illuminate\Database\Eloquent\Builder;

/**
 * The query of the runs one actor follows, newest first, for a caller that may read across owners: a list page pages
 * and searches it.
 *
 * @extends AbstractResolver<Builder<SequenceRun>>
 */
final class FollowerRunQueryResolver extends AbstractResolver
{
    private function __construct(private readonly ActorReference $follower) {}

    public static function of(ActorReference $follower): self
    {
        return self::construct(follower: $follower);
    }

    /**
     * @return Builder<SequenceRun>
     *
     * @throws CrossOwnerReadRefused
     */
    protected function resolveValue(): Builder
    {
        return SequenceRun::query()->acrossOwners()->followedBy($this->follower)->newestFirst();
    }
}
