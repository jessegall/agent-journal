<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainApiContracts;

use App\Engine\Domains\Contracts\CoreDomain;

abstract class HallsDomain implements CoreDomain
{
    public function api(): string
    {
        return HallsApi::class;
    }
}
