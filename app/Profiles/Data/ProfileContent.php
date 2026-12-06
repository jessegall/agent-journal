<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Profiles\Enums\ModelTier;
use Spatie\LaravelData\Data;

final class ProfileContent extends Data
{
    public function __construct(
        public readonly ProfileBase $base,
        public readonly string $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ProfileStartPolicy $start,
        public readonly ProfileAuthorization $authorization,
        public readonly ProfileDriverDefaultSet $driverDefaults = new ProfileDriverDefaultSet(),
    ) {}
}
