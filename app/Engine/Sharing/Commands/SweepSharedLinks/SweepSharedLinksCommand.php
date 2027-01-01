<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\SweepSharedLinks;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Ends the links that are over and lets go of what ended ones leave behind.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class SweepSharedLinksCommand extends Command {}
