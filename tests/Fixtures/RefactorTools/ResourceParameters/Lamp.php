<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourceParameters;

use App\Engine\Domains\DomainModel;

final class Lamp extends DomainModel
{
    public function asResource(): LampResource
    {
        return LampResource::from($this);
    }
}
