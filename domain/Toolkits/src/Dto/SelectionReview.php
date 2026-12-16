<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Enums\SelectionMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A checked Save of a profile's kits: what it does, the version it was made from, the frozen manifest it keeps, the
 * profile's name at the time, the choice it restores, and its fingerprint now beside the one its author saw.
 */
final class SelectionReview extends JournalDto
{
    /**
     * @param  string  $profileId
     * @param  string  $profileName
     * @param  SelectionMode  $mode
     * @param  int  $expectedVersion
     * @param  ToolkitManifestData  $manifest
     * @param  list<string>  $arrangement  the keys of the chosen kits in the order they were given
     * @param  int  $restoreVersion  the number of the choice a restore applies again; 0 for any other Save
     * @param  string  $fingerprint
     * @param  string  $givenFingerprint
     */
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly string $profileName,
        public readonly SelectionMode $mode,
        public readonly int $expectedVersion,
        public readonly ToolkitManifestData $manifest,
        public readonly array $arrangement,
        public readonly int $restoreVersion,
        public readonly string $fingerprint,
        public readonly string $givenFingerprint,
    ) {}
}
