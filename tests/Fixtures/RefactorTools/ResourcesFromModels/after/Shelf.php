<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourcesFromModels;

/**
 * A model that hands its resource its own columns.
 */
final class Shelf extends RootModel
{
    public function asResource(): ShelfResource
    {
        return ShelfResource::from($this);
    }
}

/**
 * A model that hands its resource something worked out, left for a person.
 */
final class Book extends RootModel
{
    public function asResource(): ShelfResource
    {
        return new ShelfResource($this->id, $this->actor_id, strtoupper($this->title));
    }
}
