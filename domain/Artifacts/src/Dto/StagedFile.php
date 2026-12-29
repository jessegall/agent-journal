<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

/**
 * A file of a publish whose bytes are kept already, named by its digest, with the room that was taken for it.
 */
final readonly class StagedFile
{
    public function __construct(public string $path, public string $digest, public string $fileId) {}
}
