<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where to get the machine's project copy and where to send its branch back.
 */
final class MachineProjectData extends JournalData
{
    /**
     * @param  string  $projectId
     * @param  string  $bundleId
     * @param  string  $returnId
     * @param  string  $branch
     * @param  string  $commit
     * @param  int  $bytes
     * @param  string  $digest
     * @param  Option<MachinePrivateFilesData>  $extras
     * @param  Option<string>  $prepareCommand
     * @param  bool  $snapshot
     */
    public function __construct(
        public readonly string $projectId,
        public readonly string $bundleId,
        public readonly string $returnId,
        public readonly string $branch,
        public readonly string $commit,
        public readonly int $bytes,
        public readonly string $digest,
        public readonly Option $extras = new None(),
        public readonly Option $prepareCommand = new None(),
        public readonly bool $snapshot = false,
    ) {}
}
