<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Profiles\Data\CreateProfileData;

/**
 * The hidden profile a chat's agent works by: the key it is found by and its values.
 */
final class HiddenProfileData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly CreateProfileData $profile,
    ) {}
}
