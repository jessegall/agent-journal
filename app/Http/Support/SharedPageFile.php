<?php

declare(strict_types=1);

namespace App\Http\Support;

/**
 * The finished page a reader gets, with all its words and what was left out of it.
 */
final readonly class SharedPageFile
{
    public function __construct(
        public string $html,
        public string $title,
        public string $words,
        public int $hidden,
        public int $images,
        public int $attachments,
        public int $journalLinks,
        public int $htmlBlocks,
    ) {}
}
