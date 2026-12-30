<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\StopExtensionLookup;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Ends the user's own look at a link, as they left the page that asked for it.
 *
 * @extends Command<null>
 */
final readonly class StopExtensionLookupCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $asked) {}
}
