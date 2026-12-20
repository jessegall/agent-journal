<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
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
        return Keyword::of(ActorStoreKeyword::class)->words;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdFor(Actor $actor): Option
    {
        return new Some($actor->actorId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scriptIdFor(string $scriptId): Option
    {
        return new Some($scriptId);
    }
}
