<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * What the copy of a child agent on a user's machine held when that machine last looked: the commit it stands on, and
 * what is in no other place.
 */
final class CopyStateData extends JournalData
{
    /**
     * @param  string  $head  the commit
     * @param  list<string>  $files  the first of the files that are in no commit
     * @param  int  $fileCount  how many of those there are
     * @param  list<string>  $commits  the subjects of the newest commits that are merged nowhere
     * @param  int  $commitCount  how many of those there are
     */
    public function __construct(
        public readonly string $head,
        public readonly array $files,
        public readonly int $fileCount,
        public readonly array $commits,
        public readonly int $commitCount,
    ) {}
}
