<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;

/**
 * The files of one commit of a repository.
 */
final class FetchedRepository extends JournalDto
{
    /**
     * @param  string  $commit
     * @param  array<string, string>  $files  the contents of each file by its path
     */
    public function __construct(
        public readonly string $commit,
        public readonly array $files,
    ) {}
}
