<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Profiles\Enums\ProfileChangeType;
use App\Profiles\ProfileKey;
use Spatie\LaravelData\Data;
use Domain\Profiles\Data\ScriptDiff;

/**
 * A profile an activation reached, with the revision number it appended and how it differs from the revision that was
 * active before.
 */
final class ActivatedProfile extends Data
{
    public function __construct(
        public readonly ProfileKey $key,
        public readonly int $revision,
        public readonly ProfileChangeType $change,
        public readonly ScriptDiff $script,
    ) {}
}
