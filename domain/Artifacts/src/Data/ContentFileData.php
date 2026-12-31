<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * One file of a version with its size.
 */
final class ContentFileData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly int $bytes,
    ) {}
}
