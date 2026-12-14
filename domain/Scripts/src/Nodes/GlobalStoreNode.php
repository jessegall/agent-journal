<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Actors\Contracts\Actor;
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
        return GlobalStoreKeyword::words();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdFor(Actor $actor): string
    {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function scriptIdFor(string $scriptId): string
    {
        return '';
    }
}
