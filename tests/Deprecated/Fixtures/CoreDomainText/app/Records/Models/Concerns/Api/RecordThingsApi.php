<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Models\Concerns\Api;

use Domain\External\Models\Thing;

/**
 * A generated relation API in core that reaches a domain's model, which core may never do.
 */
trait RecordThingsApi
{
    public function getThing(string $id): Thing
    {
        return Thing::query()->findOrFail($id);
    }
}
