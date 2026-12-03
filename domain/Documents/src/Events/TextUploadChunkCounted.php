<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Bus\Results\DefersUntilCommit;
use Domain\Documents\Contracts\TextUploadEvent;

/**
 * A text upload received one more chunk.
 */
final readonly class TextUploadChunkCounted implements DocumentEvent, TextUploadEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $uploadId,
    ) {}
}
