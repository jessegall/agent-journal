<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChooseTunnel;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Commands\JournalTunnelCommand;
use Domain\JournalLinks\Resources\JournalTunnelResource;

/**
 * Has the journal reached through a tunnel of the service, which opens anew when it was chosen already. In place of
 * another one, it ends the chats that were shared through that one.
 *
 * @extends JournalTunnelCommand<JournalTunnelResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Owners)]
final readonly class ChooseTunnelCommand extends JournalTunnelCommand
{
    /**
     * @param  string  $provider
     * @param  Option<string>  $seen  the mark of what was asked about before this; none when nothing was
     */
    public function __construct(
        public string $provider,
        public Option $seen = new None(),
    ) {}
}
