<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Console;

use App\Engine\Bus\CommandBus;
use App\Engine\DomainSwitches\Commands\AnnounceReloadedDomains\AnnounceReloadedDomainsCommand;
use Illuminate\Console\Command;
use Override;

/**
 * Notifies the open pages, once the server reloaded its workers, that they run the domains as switched now.
 */
final class ReloadedDomainsAnnouncer extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:announce-domains';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.domain_switches.console.reloaded_domains_announcer.description'));
    }

    /**
     * Announces the domains and gives success.
     */
    public function handle(CommandBus $commands): int
    {
        $commands->dispatch(new AnnounceReloadedDomainsCommand());

        return self::SUCCESS;
    }
}
