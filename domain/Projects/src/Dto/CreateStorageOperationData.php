<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\StorageOperationType;

/**
 * The kind of work on a storage, such as filling a new volume with a clone, and the room on its disk it keeps while it
 * runs.
 */
final class CreateStorageOperationData extends JournalDto
{
    /**
     * @param  StorageOperationType  $type
     * @param  int  $reservedBytes
     * @param  Option<string>  $starterActorId  who started it, for work that reads something as that actor
     */
    public function __construct(
        public readonly StorageOperationType $type,
        public readonly int $reservedBytes = 0,
        public readonly Option $starterActorId = new None(),
    ) {}

    /**
     * The values of work of the type, keeping the room given.
     *
     * @param  StorageOperationType  $type
     * @param  int  $reservedBytes
     * @param  Option<string>  $starterActorId
     * @return self
     */
    public static function of(
        StorageOperationType $type,
        int $reservedBytes = 0,
        Option $starterActorId = new None(),
    ): self {
        return new self($type, $reservedBytes, $starterActorId);
    }
}
