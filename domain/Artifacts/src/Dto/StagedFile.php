<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

/**
 * A file of a publish whose bytes are kept already, named by its digest.
 */
final readonly class StagedFile
{
    public function __construct(public string $path, public string $digest) {}
}
