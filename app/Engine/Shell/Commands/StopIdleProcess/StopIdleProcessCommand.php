<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\StopIdleProcess;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\StopIdleProcessData;
use App\Engine\Shell\Models\Process;

/**
 * Stops a background process that used no processor time and printed nothing for some minutes.
 *
 * @extends Command<null>
 */
#[SerializedBy(Process::class)]
final readonly class StopIdleProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public StopIdleProcessData $data,
    ) {}
}
