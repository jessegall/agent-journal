<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\EndTunnelSharedLinks;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Ends the shared pages that open through the tunnel, as that address is left.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class EndTunnelSharedLinksCommand extends Command {}
