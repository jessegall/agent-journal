<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FixProcessFiles;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;

/**
 * Records that the files a process runs from on its machine are stored, so the line can give it away.
 *
 * @extends Command<ProcessResource>
 */
final readonly class FixProcessFilesCommand extends Command
{
    public function __construct(
        #[Target(Process::class)]
        public string $processId,
    ) {}
}
