<?php

declare(strict_types=1);

namespace Domain\Profiles\Dto;

use App\Engine\Data\JournalDto;
use Domain\Profiles\Data\CreateProfileData;

/**
 * A hidden profile: the key the part of the journal that brings it gives it, and its values.
 */
final class CreateHiddenProfileData extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly CreateProfileData $profile,
    ) {}
}
