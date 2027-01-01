<?php

declare(strict_types=1);

namespace App\Engine\Storage\Commands\AnnounceStorageChange;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Says that what the journal takes on the disk was measured or cleared.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class AnnounceStorageChangeCommand extends Command {}
