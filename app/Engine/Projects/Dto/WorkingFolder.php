<?php

declare(strict_types=1);

namespace App\Engine\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The folder an agent works in: its path in the agent's container and what is mounted there for it.
 */
final class WorkingFolder extends JournalDto
{
    /**
     * @param  string  $path
     * @param  list<Mount>  $mounts
     * @param  Option<string>  $key  what the source calls the folder it mounted, kept with the run that starts in it
     * @param  bool  $hasDriverTools  whether the driver's own tools for files and commands work there; not for a folder on
     *                                another machine, which only tools of the journal reach
     * @param  Option<SharedFiles>  $sharedFiles  the files other agents find in their folder too; none for a folder the
     *                                            agent writes in together with others
     */
    public function __construct(
        public readonly string $path,
        public readonly array $mounts,
        public readonly bool $hasDriverTools = true,
        public readonly Option $key = new None(),
        public readonly Option $sharedFiles = new None(),
    ) {}

    /**
     * The folder with further mounts beside its own.
     *
     * @param  list<Mount>  $mounts
     * @return self
     */
    public function withMounts(array $mounts): self
    {
        return clone ($this, ['mounts' => [...$this->mounts, ...$mounts]]);
    }

    /**
     * The folder's own mounts, read only and seen at another path.
     *
     * @param  string  $target
     * @return list<Mount>
     */
    public function readOnlyMountsAt(string $target): array
    {
        $mounts = $this->mountsAt($target);

        return array_map(static fn (Mount $mount): Mount => $mount->seenAt($target, true), $mounts);
    }

    /**
     * The folder's own mounts, writable as they are, seen at another path.
     *
     * @param  string  $target
     * @return list<Mount>
     */
    public function mountsAt(string $target): array
    {
        $mounts = [];

        foreach ($this->mounts as $mount) {
            $isFolderMount = $mount->target === $this->path;

            if ($isFolderMount) {
                $mounts[] = $mount->seenAt($target, false);
            }
        }

        return $mounts;
    }
}
