<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\StopExtensionInstall;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Stops the install that runs, while its step still allows it.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class StopExtensionInstallCommand extends Command {}
