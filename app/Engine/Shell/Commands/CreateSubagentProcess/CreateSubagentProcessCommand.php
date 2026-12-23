<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateSubagentProcess;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;

/**
 * Creates the background process of a shell command a native child of the run runs, once it moved to the background or
 * ran for long. A quick command never gets one.
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class CreateSubagentProcessCommand extends Command
{
    /**
     * @param  string  $runId
     * @param  string  $requestId  the id the journal saved the tool request of the command under
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public string $requestId,
    ) {}
}
