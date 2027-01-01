<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Number;
use Psr\Log\LoggerInterface;

/**
 * What a round of clearing took from a Docker: how many images, and the bytes they and the build cache gave back.
 */
final class ClearedRoom extends JournalDto
{
    public function __construct(
        public readonly int $images,
        public readonly int $imageBytes,
        public readonly int $cacheBytes,
    ) {}

    /**
     * Writes one line in the journal's record, which begins with the name given for the clearing; none when nothing
     * went.
     */
    public function writeTo(LoggerInterface $log, string $clearing): void
    {
        if ($this->images === 0 && $this->cacheBytes === 0) {
            return;
        }

        $cache = Number::fileSize($this->cacheBytes, precision: 1);
        $total = Number::fileSize($this->imageBytes + $this->cacheBytes, precision: 1);

        $log->info(
            "{$clearing} removed {$this->images} images and {$cache} of build cache, freeing {$total}.",
        );
    }
}
