<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Commands\AnnounceReloadedDomains;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\DomainSwitches\Events\DomainsReloaded;
use Generator;

#[Handles(AnnounceReloadedDomainsCommand::class)]
final readonly class AnnounceReloadedDomainsHandler extends CommandHandler
{
    /**
     * Raises that the domains are reloaded.
     *
     * @param  AnnounceReloadedDomainsCommand  $command
     * @return Generator<int, DomainsReloaded, mixed, null>
     */
    public function handle(AnnounceReloadedDomainsCommand $command): Generator
    {
        yield new DomainsReloaded();

        return null;
    }
}
