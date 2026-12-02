<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The profiles an agent may delegate a job to through the journal and the limits of its tree of children; with no
 * profile listed, it delegates nothing.
 */
#[MapName(SnakeCaseMapper::class)]
final class DelegationPolicy extends Data
{
    /**
     * @param  list<string>  $profiles  the profile keys a job may be delegated to
     */
    public function __construct(
        public readonly array $profiles = [],
        public readonly int $directLimit = 4,
        public readonly int $treeLimit = 8,
        public readonly int $depthLimit = 2,
        public readonly int $jobMinutes = 60,
        public readonly int $briefLimit = 32,
        public readonly int $checkoutLimit = 8,
    ) {}

    public function permits(ProfileKey $profile): bool
    {
        return in_array($profile->key, $this->profiles, true);
    }

    public function isDisabled(): bool
    {
        return $this->profiles === [];
    }
}
