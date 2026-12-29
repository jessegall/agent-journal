<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

/**
 * A file written beside the kept ones, with its digest, its size and its first bytes.
 */
final readonly class HeldFile
{
    public function __construct(public string $path, public string $digest, public int $size, public string $start) {}
}
