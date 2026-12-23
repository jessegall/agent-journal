<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\PruneProcesses;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Deletes the given processes that ended, and tells which went.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class PruneProcessesCommand extends Command
{
    /**
     * @param  list<string>  $processIds
     */
    public function __construct(public array $processIds) {}
}
