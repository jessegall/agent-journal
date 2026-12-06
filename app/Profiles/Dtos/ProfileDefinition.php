<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileBase;
use App\Profiles\Data\ProfileDriverDefaultSet;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Data\ProfileStartPolicy;
use App\Profiles\Enums\ModelTier;
use App\Profiles\ProfileKey;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Dto;

/**
 * What an owner activates for one profile: its stable key, label and the content of its next revision, its start
 * policy included. A null skill allowlist means every applicable skill; an empty one means none.
 */
final class ProfileDefinition extends Dto
{
    /**
     * The properties differsFrom leaves out: they name the profile or record where it came from, not how it is set up.
     */
    private const array NOT_CONFIGURATION = [
        'key',
        'label',
        'description',
        'start.provenance',
    ];

    public function __construct(
        public readonly ProfileKey $key,
        public readonly string $label,
        public readonly ProfileBase $base,
        public readonly string $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ProfileStartPolicy $start,
        public readonly ProfileAuthorization $authorization,
        public readonly string $description = '',
        public readonly ProfileDriverDefaultSet $driverDefaults = new ProfileDriverDefaultSet(),
    ) {}

    /**
     * Whether this definition configures the profile differently from the revision it would follow: its key, label and
     * revision name it, and the provenance of its start policy and whether a start awaits review do not configure it.
     */
    public function differsFrom(ProfileSnapshot $active): bool
    {
        return ! Reflector::propertiesMatch($this, $active, self::NOT_CONFIGURATION);
    }
}
