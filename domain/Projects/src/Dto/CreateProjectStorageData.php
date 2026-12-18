<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Enums\StorageType;

/**
 * Where a project's files lie: a folder on the server or a volume, by its path or name.
 */
final class CreateProjectStorageData extends JournalDto
{
    public function __construct(
        public readonly StorageType $type,
        public readonly string $location,
    ) {}

    /**
     * The values of a folder at the location.
     */
    public static function ofFolder(string $location): self
    {
        return new self(StorageType::Folder, $location);
    }
}
