<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationHasReads;

use App\Engine\Attributes\Generated;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The reads of a shelf's relations.
 */
#[Generated('model-api')]
trait ShelfRelationApi
{
    /**
     * @return Option<string>
     */
    public function findLentBook(): Option
    {
        return new None();
    }

    public function hasLentBook(): bool
    {
        return false;
    }

    /**
     * @return Option<string>
     */
    public function findRoom(): Option
    {
        return new None();
    }
}
