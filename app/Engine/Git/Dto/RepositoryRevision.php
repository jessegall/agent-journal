<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Git\Enums\RevisionType;

/**
 * One branch, tag or commit of a repository.
 */
final class RepositoryRevision extends JournalDto
{
    public function __construct(
        public readonly RevisionType $type,
        public readonly string $name,
    ) {}
}
