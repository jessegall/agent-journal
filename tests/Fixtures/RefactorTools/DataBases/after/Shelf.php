<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

use Tests\Fixtures\RefactorTools\DataBases\Resources\ShelfResource;

/**
 * Stands for a model: its asResource() is the only way its fields leave.
 */
final class Shelf
{
    public function __construct(public int $width) {}

    /**
     * The shelf as it goes out.
     */
    public function asResource(): ShelfResource
    {
        return ShelfResource::from(['width' => $this->width]);
    }
}
