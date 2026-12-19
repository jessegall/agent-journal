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

final readonly class RoomsApi implements DomainApi
{
    /**
     * Its name.
     */
    public function name(): string
    {
        return 'rooms';
    }
}

final readonly class RoomsSecondApi implements DomainApi
{
    /**
     * Its name.
     */
    public function name(): string
    {
        return 'second';
    }
}
