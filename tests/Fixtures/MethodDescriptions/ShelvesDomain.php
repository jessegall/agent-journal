<?php

declare(strict_types=1);

namespace Tests\Fixtures\MethodDescriptions;

use App\Engine\Domains\Contracts\Domain;

abstract class ShelvesDomain implements Domain
{
    public function requires(): array
    {
        return [];
    }
}
