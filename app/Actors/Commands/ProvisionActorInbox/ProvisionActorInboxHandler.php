<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Resolvers\Actors\DefaultInboxHolderResolver;
use Generator;

/**
 * Opens a plain inbox for the actor and lets the actor name it as its default.
 */
#[Atomic]
final readonly class ProvisionActorInboxHandler implements CommandHandler
{
    /**
     * @return Generator<int, OpenInboxCommand, mixed, void>
     */
    public function handle(ProvisionActorInboxCommand $command): Generator
    {
        $holder = DefaultInboxHolderResolver::forActor($command->actor)->resolve();

        $locked = $holder::findLockedHolder($command->actor->id);

        if (! $locked->hasDefaultInbox()) {
            $inbox = yield from Child::result(new OpenInboxCommand([$command->actor], $command->label));

            $locked->nameDefaultInbox($inbox->id);
        }

        $holder->rememberDefaultInbox($locked->defaultInboxId());
    }
}
