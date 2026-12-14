<?php

declare(strict_types=1);

namespace Domain\Projects\Dtos;

use App\Engine\Data\JournalDto;
use Domain\Projects\Enums\StorageType;

/**
 * Where a project's files lie: a folder on the server or a volume, by its path or name.
 */
final class CreateProjectStorage extends JournalDto
{
    public function __construct(
        public readonly StorageType $type,
        public readonly string $location,
    ) {}

    /**
     * The values of files of the type at the location.
     */
    public static function of(StorageType $type, string $location): self
    {
        return self::from(['type' => $type, 'location' => $location]);
    }
}
