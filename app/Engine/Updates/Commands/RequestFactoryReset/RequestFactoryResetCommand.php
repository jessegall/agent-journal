<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestFactoryReset;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Requests that the host updater delete everything in the journal and start it again as a bare new installation.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class RequestFactoryResetCommand extends Command {}
