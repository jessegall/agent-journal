<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChooseTunnel;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Resources\JournalTunnelResource;

/**
 * Has the journal reached through a tunnel of the service. In place of another one, it ends the chats that were shared
 * through that one. Chosen again, it opens anew.
 *
 * @extends JournalTunnelCommand<JournalTunnelResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Owners)]
final readonly class ChooseTunnelCommand extends JournalTunnelCommand
{
    public function __construct(public string $provider) {}
}
