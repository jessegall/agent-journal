<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The exact command line a permit lets run once: where, the digest of how it was classified, and the classes approved.
 *
 * @deprecated
 */
final class PermittedLine extends Dto
{
    /**
     * @param  list<string>  $approvedClasses
     */
    public function __construct(
        public readonly string $line,
        public readonly string $workingFolder,
        public readonly string $classificationDigest,
        public readonly array $approvedClasses,
    ) {}
}
