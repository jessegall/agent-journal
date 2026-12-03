<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelResources\Models;

use App\Support\Eloquent\JournalModel;
use Tests\Fixtures\ModelResources\Resources\FurnitureResource;

/**
 * A model that gives the Resource another model gives too, which is listed.
 */
final class Table extends JournalModel
{
    public function asResource(): FurnitureResource
    {
        return FurnitureResource::from($this);
    }
}
