<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Enums\ProfileChangeType;
use Spatie\LaravelData\Data;

/**
 * A profile an activation reached, with the revision number it appended and how it differs from the revision that was
 * active before.
 *
 * @deprecated
 */
final class ActivatedProfile extends Data
{
    public function __construct(
        public readonly StartProfileKey $key,
        public readonly int $revision,
        public readonly ProfileChangeType $change,
        public readonly ScriptDiff $script,
    ) {}
}
