<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives\Contracts;

use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Reads one format of release archive without unpacking it: what it holds, and the bytes of one file at a time.
 */
interface ArchiveReader
{
    /**
     * Every file the archive holds, in its order; refused when one has a path outside the archive, or when it holds more
     * than the limits allow.
     *
     * @return list<ArchiveMember>
     *
     * @throws ArchiveRefused
     */
    public function members(string $path): array;

    /**
     * Writes the one file of the archive to the destination.
     *
     * @throws ArchiveRefused
     */
    public function extract(string $path, string $member, string $destination): void;
}
