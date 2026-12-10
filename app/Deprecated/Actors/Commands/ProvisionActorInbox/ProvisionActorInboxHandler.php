<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Commands\ProvisionActorInbox;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Deprecated\Resolvers\Actors\DefaultInboxHolderResolver;
use Generator;
use App\Deprecated\Actors\Commands\ProvisionActorInbox\ProvisionActorInboxCommand;

/**
 * Opens a plain inbox for the actor and lets the actor name it as its default.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ProvisionActorInboxHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, OpenInboxCommand, mixed, void>
     */
    public function handle(ProvisionActorInboxCommand $command): Generator
    {
        $actor = $command->actor;

        $holder = DefaultInboxHolderResolver::forActor($actor)->resolve();

        $locked = $holder::findLockedHolder($actor->id);

        if (! $locked->hasDefaultInbox()) {
            $inbox = yield from $this->childResult(new OpenInboxCommand([$actor], $command->label));

            $locked->nameDefaultInbox($inbox->id);
        }

        $holder->rememberDefaultInbox($locked->defaultInboxId());
    }
}
