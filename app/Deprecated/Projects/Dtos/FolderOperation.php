<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One preparation of a project folder: the folder, the operation and the generation its answer must match.
 *
 * @deprecated
 */
final class FolderOperation extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $folderId,
        #[Ulid]
        public readonly string $operationId,
        public readonly int $generation,
    ) {}
}
