<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a profile.
 */
interface ProfileEvent extends BusMessage
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the profile the event is about.
     */
    public string $profileId { get; }
}
