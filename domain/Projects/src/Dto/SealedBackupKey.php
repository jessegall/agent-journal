<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

/**
 * The reference of a backup's sealed key, with the id of the project it was sealed for.
 */
final readonly class SealedBackupKey
{
    public function __construct(
        public string $projectId,
        public string $reference,
    ) {}
}
