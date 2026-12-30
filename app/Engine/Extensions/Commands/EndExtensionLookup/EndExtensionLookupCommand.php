<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\EndExtensionLookup;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Passes on that a user's look at a link ended, so their open page reads it.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class EndExtensionLookupCommand extends Command
{
    public function __construct(public string $actorId) {}
}
