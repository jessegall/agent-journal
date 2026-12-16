<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\BuildTargetData;

/**
 * One build a profile's applied choice needs: whose choice, which version of it, its digest, and the target with its
 * digest.
 */
final class BuildRequest extends JournalDto
{
    public function __construct(
        public readonly string $profileId,
        public readonly string $profileName,
        public readonly int $choiceVersion,
        public readonly string $selectionDigest,
        public readonly BuildTargetData $target,
        public readonly string $targetDigest,
    ) {}
}
