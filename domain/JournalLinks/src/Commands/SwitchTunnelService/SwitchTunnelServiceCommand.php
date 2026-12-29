<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SwitchTunnelService;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\JournalLinks\Commands\JournalTunnelCommand;

/**
 * Has a service offered for a tunnel or not. Its sign-in stays while it is off.
 *
 * @extends JournalTunnelCommand<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Owners)]
final readonly class SwitchTunnelServiceCommand extends JournalTunnelCommand
{
    public function __construct(
        public string $provider,
        public bool $isOn,
    ) {}
}
