<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;

/**
 * Where a repository stands now: the newest commit of a branch and its versions.
 */
final class RepositoryRefs extends JournalDto
{
    /**
     * @param  string  $commit
     * @param  list<RepositoryVersion>  $versions  the highest first
     */
    public function __construct(
        public readonly string $commit,
        public readonly array $versions = [],
    ) {}
}
