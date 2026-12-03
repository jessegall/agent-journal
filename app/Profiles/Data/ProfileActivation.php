<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Profiles\Dtos\ActivatedProfile;
use Spatie\LaravelData\Data;

/**
 * What one activation appended: each profile it reached, in the order it was given, and the hash of the configuration
 * every revision it appended carries.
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
