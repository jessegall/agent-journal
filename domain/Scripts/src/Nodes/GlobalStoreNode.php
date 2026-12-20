<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Keywords\GlobalStoreKeyword;
use Override;

/**
 * GLOBAL STORE: one value for every script that names it.
 */
final class GlobalStoreNode extends StoreNode
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return Keyword::of(GlobalStoreKeyword::class)->words;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdFor(Actor $actor): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scriptIdFor(string $scriptId): Option
    {
        return new None();
    }
}
