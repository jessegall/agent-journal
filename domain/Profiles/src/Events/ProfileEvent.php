<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Profiles\Models\Profile;

/**
 * Something happened to a profile.
 */
#[PlacedIn(Profile::class, 'profileId')]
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
