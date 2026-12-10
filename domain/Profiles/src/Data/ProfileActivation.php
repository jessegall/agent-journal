<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use Spatie\LaravelData\Data;

/**
 * What one activation appended: each profile it reached, in the order it was given, and the hash of the configuration
 * every revision it appended carries.
 *
 * @deprecated
 */
final class ProfileActivation extends Data
{
    /**
     * @param  list<ActivatedProfile>  $profiles
     */
    public function __construct(
        public readonly array $profiles,
        public readonly string $configurationDigest,
    ) {}
}
