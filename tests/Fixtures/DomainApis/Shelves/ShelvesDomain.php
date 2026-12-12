<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainApis\Shelves;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainApi;

abstract class ShelvesDomain implements Domain
{
    public function api(): string
    {
        return ShelvesApi::class;
    }
}

final readonly class ShelvesApi implements DomainApi {}
