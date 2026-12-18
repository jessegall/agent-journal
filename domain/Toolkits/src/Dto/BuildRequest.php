<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Data\ToolkitManifestData;

/**
 * One build a set of toolkits needs: the frozen manifest with its digest, and the target with its digest.
 */
final class BuildRequest extends JournalDto
{
    public function __construct(
        public readonly ToolkitManifestData $manifest,
        public readonly string $selectionDigest,
        public readonly BuildTargetData $target,
        public readonly string $targetDigest,
    ) {}
}
