<?php

declare(strict_types=1);

namespace App\Support\Files\Data;

use Spatie\LaravelData\Dto;

/**
 * The sha256 of a file, with the stat it was read under.
 */
final class KeptDigest extends Dto
{
    public function __construct(public readonly FileStat $stat, public readonly string $digest) {}
}
