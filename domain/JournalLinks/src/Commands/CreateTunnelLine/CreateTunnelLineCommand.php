<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CreateTunnelLine;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\JournalLinks\Commands\JournalTunnelCommand;

/**
 * Makes the line that takes over the sign-in a program keeps on a machine, by the number the machine gave it.
 *
 * @extends JournalTunnelCommand<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class CreateTunnelLineCommand extends JournalTunnelCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $provider,
        public int $number = 1,
    ) {}
}
