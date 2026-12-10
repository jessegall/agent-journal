<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile was created.
 */
final readonly class ProfileCreated implements ProfileEvent
{
    public function __construct(public string $profileId, public int $number) {}
}
