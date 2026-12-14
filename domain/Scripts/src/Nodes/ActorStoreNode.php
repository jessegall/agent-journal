<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Actors\Contracts\Actor;
use Domain\Scripts\Keywords\ActorStoreKeyword;
use Override;

/**
 * ACTOR STORE: one value for each actor the script runs for.
 */
final class ActorStoreNode extends StoreNode
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return ActorStoreKeyword::words();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdFor(Actor $actor): string
    {
        return $actor->getKey();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scriptIdFor(string $scriptId): string
    {
        return $scriptId;
    }
}
