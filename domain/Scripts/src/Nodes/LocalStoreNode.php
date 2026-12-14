<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Actors\Contracts\Actor;
use Domain\Scripts\Keywords\LocalStoreKeyword;
use Override;

/**
 * LOCAL STORE: one value for the script.
 */
final class LocalStoreNode extends StoreNode
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyword(): string
    {
        return LocalStoreKeyword::words();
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
        return $scriptId;
    }
}
