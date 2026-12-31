<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceStubs\Models;

use App\Engine\Domains\RootModel;
use Tests\Fixtures\RefactorTools\ResourceStubs\Resources\CrateResource;

final class Crate extends RootModel
{
    public function asResource(): CrateResource
    {
        return CrateResource::from($this);
    }
}
