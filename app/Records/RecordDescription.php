<?php

declare(strict_types=1);

namespace App\Records;

/**
 * @deprecated
 */
final readonly class RecordDescription
{
    public function __construct(
        public string $title,
        public string $brief,
        public int $revision,
    ) {}
}
