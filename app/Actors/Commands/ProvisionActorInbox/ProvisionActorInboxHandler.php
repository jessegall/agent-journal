<?php

declare(strict_types=1);

namespace App\Actors\Commands\ProvisionActorInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Resolvers\Actors\DefaultInboxHolderResolver;
use Generator;

/**
 * Opens a plain inbox for the actor and lets the actor name it as its default.
 */
#[Atomic]
#[RunContext(CommandEntry::Application, 'provision actor inbox')]
final readonly class ProvisionActorInboxHandler implements CommandHandler
{
    /**
     * @return Generator<int, OpenInboxCommand, mixed, void>
     */
    public function handle(ProvisionActorInboxCommand $command): Generator
    {
        $actor = $command->actor;

        $holder = DefaultInboxHolderResolver::forActor($actor)->resolve();

        $locked = $holder::findLockedHolder($actor->id);

        if (! $locked->hasDefaultInbox()) {
            $inbox = yield from Child::result(new OpenInboxCommand([$actor], $command->label));

            $locked->nameDefaultInbox($inbox->id);
        }

        $holder->rememberDefaultInbox($locked->defaultInboxId());
    }
}
