<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives\Dto;

use App\Engine\Data\JournalDto;

/**
 * One file of a release archive: its path in it and its size once unpacked.
 */
final class ArchiveMember extends JournalDto
{
    public function __construct(public readonly string $path, public readonly int $bytes) {}
}
