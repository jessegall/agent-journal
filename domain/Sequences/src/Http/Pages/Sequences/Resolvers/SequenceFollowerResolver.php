<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Exceptions\CrossOwnerReadRefused;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Sequences\Models\SequenceRun;

/**
 * The actors that follow sequence runs, each once, for a caller that may read every owner's runs.
 *
 * @extends AbstractResolver<list<ActorReference>>
 */
final class SequenceFollowerResolver extends AbstractResolver
{
    private function __construct() {}

    public static function all(): self
    {
        return self::construct();
    }

    /**
     * @return list<ActorReference>
     *
     * @throws CrossOwnerReadRefused
     */
    protected function resolveValue(): array
    {
        $runs = SequenceRun::query()
            ->acrossOwners()
            ->onePerFollower()
            ->limit(SequenceRun::FOLLOWER_LIMIT)
            ->get();

        return array_values($runs->map(self::followerOf(...))->all());
    }

    private static function followerOf(SequenceRun $run): ActorReference
    {
        return $run->owningActor();
    }
}
