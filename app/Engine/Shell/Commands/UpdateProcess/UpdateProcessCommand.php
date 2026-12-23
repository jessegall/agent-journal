<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\UpdateProcess;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Changes what a process an agent started is for.
 *
 * @extends Command<ProcessResource>
 */
#[SerializedBy(Process::class)]
final readonly class UpdateProcessCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public UpdateProcessData $data,
    ) {}
}
