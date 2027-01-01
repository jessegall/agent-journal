<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;

/**
 * The paths of an image that are laid over it again when more is built on it, and their digest.
 */
final class ImageSeal extends JournalDto
{
    /**
     * @param  SealPaths  $paths
     * @param  string  $digest
     */
    public function __construct(
        public readonly SealPaths $paths,
        public readonly string $digest,
    ) {}

    /**
     * Whether the other image holds the same as this seal has it.
     */
    public function matches(self $other): bool
    {
        return $this->digest === $other->digest;
    }
}
