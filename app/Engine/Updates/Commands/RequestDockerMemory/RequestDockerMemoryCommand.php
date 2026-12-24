<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestDockerMemory;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Restarts Docker with the memory chosen for it, such as again after it failed.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class RequestDockerMemoryCommand extends Command {}
