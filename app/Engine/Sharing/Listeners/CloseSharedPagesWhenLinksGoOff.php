<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Sharing\Commands\PauseSharedLinkLease\PauseSharedLinkLeaseCommand;
use App\Engine\Sharing\PublicLinks;

/**
 * Refuses every shared page as soon as public links are switched off.
 */
final readonly class CloseSharedPagesWhenLinksGoOff
{
    public function __construct(private PublicLinks $links, private CommandBus $commands) {}

    public function handle(SettingUpdated $event): void
    {
        if ($event->key === PublicLinks::ON_SETTING && ! $this->links->areOn()) {
            $this->commands->dispatch(new PauseSharedLinkLeaseCommand());
        }
    }
}
