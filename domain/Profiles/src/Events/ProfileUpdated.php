<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * A profile changed.
 */
final readonly class ProfileUpdated implements ProfileEvent
{
    public function __construct(public string $profileId, public int $number) {}
}
