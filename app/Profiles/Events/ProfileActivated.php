<?php

declare(strict_types=1);

namespace App\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A profile is back in new starts, under its label and description.
 */
final readonly class ProfileActivated implements ProfileEvent
{
    use DefersUntilCommit;

    public function __construct(public string $profileId) {}
}
