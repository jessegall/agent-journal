<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * The findings a filter leaves, counted: how many, in how many files, and how many of them are new.
 */
final readonly class FindingSum
{
    public function __construct(
        public int $findings,
        public int $files,
        public int $new,
    ) {}
}
