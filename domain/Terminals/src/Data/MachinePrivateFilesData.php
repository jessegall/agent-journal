<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * The private file transfer reserved alongside one machine's Git copy.
 */
final class MachinePrivateFilesData extends JournalData
{
    /**
     * @param  string  $bundleId
     * @param  int  $bytes
     * @param  string  $digest
     * @param  list<string>  $paths
     */
    public function __construct(
        public readonly string $bundleId,
        public readonly int $bytes,
        public readonly string $digest,
        public readonly array $paths,
    ) {}
}
