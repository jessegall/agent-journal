<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Actors\Contracts\DefaultInboxProvisioner;
use App\Actors\DefaultInboxes;
use App\Bus\Contracts\CommandHandler;

/**
 * Opens a plain inbox for the actor and lets the actor name it as its default.
 */
final readonly class ProvisionActorInboxHandler implements CommandHandler
{
    public function __construct(private DefaultInboxes $inboxes, private DefaultInboxProvisioner $provisioning) {}

    public function handle(ProvisionActorInboxCommand $command): void
    {
        $this->provisioning->provision($this->inboxes->holderOf($command->actor), $command->label);
    }
}
