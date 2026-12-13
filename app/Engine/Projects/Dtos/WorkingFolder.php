<?php

declare(strict_types=1);

namespace App\Engine\Projects\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dtos\Mount;

/**
 * The folder an agent works in: its path in the agent's container and what is mounted there for it.
 */
final class WorkingFolder extends JournalDto
{
    /**
     * @param  list<Mount>  $mounts
     */
    public function __construct(
        public readonly string $path,
        public readonly array $mounts,
    ) {}

    /**
     * The folder's own mounts, read only and seen at another path.
     *
     * @return list<Mount>
     */
    public function readOnlyMountsAt(string $target): array
    {
        $mounts = [];

        foreach ($this->mounts as $mount) {
            $isFolderMount = $mount->target === $this->path;

            if ($isFolderMount) {
                $mounts[] = Mount::readOnly($mount->source, $target);
            }
        }

        return $mounts;
    }
}
