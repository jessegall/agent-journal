<?php

declare(strict_types=1);

namespace App\Files\Values;

/**
 * The sha256 of a file, with the stat it was read under.
 */
final readonly class KeptDigest
{
    public function __construct(public FileStat $stat, public string $digest) {}
}
