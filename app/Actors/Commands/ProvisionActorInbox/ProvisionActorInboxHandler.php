<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Actors\Contracts\DefaultInboxProvisioner;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Actors\DefaultInboxHolderResolver;

/**
 * Opens a plain inbox for the actor and lets the actor name it as its default.
 */
final readonly class ProvisionActorInboxHandler implements CommandHandler
{
    public function __construct(private DefaultInboxProvisioner $provisioning) {}

    public function handle(ProvisionActorInboxCommand $command): void
    {
        $holder = DefaultInboxHolderResolver::forActor($command->actor)->resolve();
        $this->provisioning->provision($holder, $command->label);
    }
}
