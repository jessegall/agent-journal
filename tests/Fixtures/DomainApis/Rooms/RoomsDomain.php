<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainApis\Rooms;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainApi;

abstract class RoomsDomain implements Domain
{
    public function api(): string
    {
        return RoomsApi::class;
    }
}

final readonly class RoomsApi implements DomainApi {}

final readonly class RoomsSecondApi implements DomainApi {}
