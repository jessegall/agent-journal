<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * Raised when the parts of a shipped profile got other values.
 */
final readonly class ProfileShippedPartsChanged extends ProfileUpdated
{
}
