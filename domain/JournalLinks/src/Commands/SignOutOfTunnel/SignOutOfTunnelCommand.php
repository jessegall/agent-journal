<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SignOutOfTunnel;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\JournalLinks\Commands\JournalTunnelCommand;

/**
 * Closes the tunnel of the service and forgets its sign-in, here and at a service that ends one.
 *
 * @extends JournalTunnelCommand<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Owners)]
final readonly class SignOutOfTunnelCommand extends JournalTunnelCommand
{
    public function __construct(public string $provider) {}
}
