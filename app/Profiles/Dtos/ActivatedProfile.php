<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Enums\ProfileChangeType;
use Spatie\LaravelData\Dto;

/**
 * A profile an activation reached, with the revision number it appended and how it differs from the revision that was
 * active before.
 */
final class ActivatedProfile extends Dto
{
    public function __construct(
        public readonly ProfileKey $key,
        public readonly int $revision,
        public readonly ProfileChangeType $change,
        public readonly ScriptDiff $script,
    ) {}
}
