<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CancelTunnelLine;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\JournalLinks\Commands\JournalTunnelCommand;

/**
 * Has the line that takes a sign-in over work no longer.
 *
 * @extends JournalTunnelCommand<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class CancelTunnelLineCommand extends JournalTunnelCommand
{
    public function __construct(public string $provider) {}
}
