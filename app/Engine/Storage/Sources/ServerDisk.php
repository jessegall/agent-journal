<?php

declare(strict_types=1);

namespace App\Engine\Storage\Sources;

use App\Engine\Storage\Contracts\DiskSource;
use App\Engine\Storage\Dto\Disk;
use App\Engine\Storage\StorageReport;
use Override;

/**
 * The disk of the server, on which the volumes of the journal lie.
 */
final readonly class ServerDisk implements DiskSource
{
    public function __construct(private StorageReport $report) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function disks(): array
    {
        $disks = [];

        foreach ($this->report->disk() as $space) {
            $name = __('core.engine.storage.server');

            $disks[] = new Disk('server', $name, $space->totalBytes, $space->freeBytes);
        }

        return $disks;
    }
}
