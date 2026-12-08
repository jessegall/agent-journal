<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile is back in new starts, under its label and description.
 */
final readonly class ProfileActivated implements ProfileEvent
{
    public function __construct(public string $profileId) {}
}
