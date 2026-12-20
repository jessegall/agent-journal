<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\JournalData;

/**
 * A chapter of a document: its number, its heading and the lines it stands on, the chapters under it included.
 */
final class DocumentChapterData extends JournalData
{
    public function __construct(
        public readonly int $chapter,
        public readonly string $heading,
        public readonly int $level,
        public readonly int $fromLine,
        public readonly int $toLine,
    ) {}
}
