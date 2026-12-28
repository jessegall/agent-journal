<?php

declare(strict_types=1);

namespace App\Engine\Projects\Dto;

use App\Engine\Data\JournalDto;

/**
 * The files several agents find in their folders alike, by a name all of them have for these files.
 */
final class SharedFiles extends JournalDto
{
    /**
     * @param  string  $key
     * @param  bool  $areOwn  whether each agent has these files for itself and may change its own, as in a copy; others
     *                        can change those of a folder agents only read
     */
    private function __construct(
        public readonly string $key,
        public readonly bool $areOwn,
    ) {}

    /**
     * The files every copy of the repository at the commit begins with.
     */
    public static function ofCommit(string $repositoryId, string $commit): self
    {
        return new self("{$repositoryId}@{$commit}", true);
    }

    /**
     * The files of one folder, for the agents that only read it.
     */
    public static function ofFolder(string $folderId): self
    {
        return new self($folderId, false);
    }
}
