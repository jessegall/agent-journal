<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CloseTunnel;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\JournalLinks\Commands\JournalTunnelCommand;

/**
 * Closes the tunnel, so other journals no longer reach this one through it.
 *
 * @extends JournalTunnelCommand<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Owners)]
final readonly class CloseTunnelCommand extends JournalTunnelCommand {}
