<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RestartDocker;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Restarts Docker with the memory it has, so it runs at the priority of a program the user opened.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class RestartDockerCommand extends Command {}
