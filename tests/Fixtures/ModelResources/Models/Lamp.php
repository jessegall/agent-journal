<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelResources\Models;

use App\Support\Eloquent\JournalModel;
use Tests\Fixtures\ModelResources\Resources\LampResource;

/**
 * A model that gives its own Resource, which passes.
 */
final class Lamp extends JournalModel
{
    public function asResource(): LampResource
    {
        return LampResource::from($this);
    }
}
