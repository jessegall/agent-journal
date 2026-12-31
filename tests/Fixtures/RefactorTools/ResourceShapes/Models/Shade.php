<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceShapes\Models;

use App\Engine\Domains\RootModel;
use Tests\Fixtures\RefactorTools\ResourceShapes\Resources\ShadeResource;

/**
 * @property string $id
 * @property string $colour
 */
final class Shade extends RootModel
{
    public function asResource(): ShadeResource
    {
        return ShadeResource::from($this);
    }
}
