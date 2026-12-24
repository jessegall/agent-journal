<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\CancelDockerMemory;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Lets Docker keep the memory it has, while agents still finish before it restarts.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class CancelDockerMemoryCommand extends Command {}
