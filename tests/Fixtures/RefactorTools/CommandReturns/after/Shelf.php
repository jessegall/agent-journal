<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Domains\DomainModel;
use Override;

/**
 * A shelf, a model the bus gives back as its resource.
 */
final class Shelf extends DomainModel
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ShelfResource
    {
        return ShelfResource::from($this);
    }
}
