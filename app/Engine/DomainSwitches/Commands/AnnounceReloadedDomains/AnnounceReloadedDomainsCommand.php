<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\AnnounceReloadedDomains;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Notifies the open pages that the server runs the domains as they are switched now.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class AnnounceReloadedDomainsCommand extends Command {}
