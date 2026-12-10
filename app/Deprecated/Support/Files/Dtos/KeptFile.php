<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Support\Files\Dtos\FileStat;

/**
 * The bytes of a file kept for repeated reads, with the fingerprint they were read under and, once a read asked for
 * it, the decoded JSON.
 *
 * @deprecated
 */
final class KeptFile extends Dto
{
    /**
     * @param  array<array-key, mixed>|null  $decoded
     */
    public function __construct(
        public readonly FileStat $stat,
        public readonly string $bytes,
        public readonly array|null $decoded = null,
    ) {}

    public function size(): int
    {
        return strlen($this->bytes);
    }
}
