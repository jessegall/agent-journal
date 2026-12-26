<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * What a user's machine is to do with the copy of a child agent: remove it when it still stands on the commit and holds
 * no other loose files than those that may be lost, or remove it however it stands.
 */
final class CopyRemovalData extends JournalData
{
    /**
     * @param  string  $branch
     * @param  string  $head  the commit; empty when it is removed by force
     * @param  list<string>  $files  the files that may be lost
     * @param  bool  $isForced
     */
    public function __construct(
        public readonly string $branch,
        public readonly string $head,
        public readonly array $files,
        public readonly bool $isForced,
    ) {}

    /**
     * The removal of a copy while it stands as it was read.
     *
     * @param  string  $branch
     * @param  CopyStateData  $state
     * @param  list<string>  $lostFiles
     * @return self
     */
    public static function asRead(string $branch, CopyStateData $state, array $lostFiles): self
    {
        return new self($branch, $state->head, $lostFiles, isForced: false);
    }

    /**
     * The removal of a copy with all it holds.
     */
    public static function byForce(string $branch): self
    {
        return new self($branch, head: '', files: [], isForced: true);
    }
}
