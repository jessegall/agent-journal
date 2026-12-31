<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\EndUnstartedProcess;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Ends a process whose machine never ran it.
 *
 * @extends Command<ProcessResource>
 */
final readonly class EndUnstartedProcessCommand extends Command
{
    /**
     * @param  string  $processId
     * @param  string  $reason  why it did not start, as its agent reads it
     */
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
        public string $reason,
    ) {}
}
