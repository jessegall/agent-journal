<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Profiles\Models\AddressRequest;

/**
 * Something that happened to the addresses an agent requested.
 */
#[PlacedIn(AddressRequest::class, 'requestId')]
interface AddressRequestEvent extends BusMessage
{
    /**
     * The id of the request the event is about.
     */
    public string $requestId { get; }
}
