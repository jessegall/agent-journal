<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceStubs\Models;

use App\Engine\Domains\RootModel;
use Tests\Fixtures\RefactorTools\ResourceStubs\Resources\LidResource;

final class Lid extends RootModel
{
    public function asResource(): LidResource
    {
        return LidResource::from($this);
    }
}
