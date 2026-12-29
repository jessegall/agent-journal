<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * Raised when a user keeps their own values of a shipped profile.
 */
final readonly class ProfileValuesKept extends ProfileUpdated
{
}
