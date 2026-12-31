<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * The findings of one rule, of one folder or all of them, counted: how many, in how many files, and how many of them are new.
 */
final readonly class FindingGroup
{
    public function __construct(
        public string $name,
        public int $findings,
        public int $files,
        public int $new,
    ) {}
}
