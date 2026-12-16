<?php

declare(strict_types=1);

namespace App\Drivers\Dto;

use App\Engine\Data\JournalDto;

/**
 * A file a build context takes: where it lies on this machine, the path it gets in the context, its mode and the
 * SHA-256 its bytes must have.
 */
final class StagedFile extends JournalDto
{
    /**
     * The modes a file in a build context may have: readable, or readable and runnable.
     */
    public const array MODES = [
        '0644',
        '0755',
    ];

    /**
     * @param  string  $source
     * @param  string  $destination  a relative path inside the context, such as rg
     * @param  string  $mode  0644 or 0755
     * @param  string  $digest  the SHA-256 of its bytes, in hexadecimal
     */
    public function __construct(
        public readonly string $source,
        public readonly string $destination,
        public readonly string $mode,
        public readonly string $digest,
    ) {}
}
