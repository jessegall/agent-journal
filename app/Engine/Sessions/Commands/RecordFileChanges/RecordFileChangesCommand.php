<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordFileChanges;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;

/**
 * Records the files a run's file watcher found changed.
 *
 * @extends Command<DriverRunResource>
 */
#[ChangesOwnRows]
final readonly class RecordFileChangesCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public RecordFileChangesData $data,
    ) {}
}
