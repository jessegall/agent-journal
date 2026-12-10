<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile was deleted.
 */
final readonly class ProfileDeleted implements ProfileEvent
{
    public function __construct(public string $profileId, public int $number) {}
}
