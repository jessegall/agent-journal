<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * One screen the index names.
 */
final class ArtifactScreenData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $title,
        public readonly int $width,
        public readonly int $height,
    ) {}
}
