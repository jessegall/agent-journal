<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\FixedValue;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Binds the journal's built-in inboxes to their names: the main inbox, which forwards to its members, and the system
 * inbox; an inbox already bound to its name is kept, and the main inbox forwards either way.
 */
final readonly class InstallInboxesHandler implements CommandHandler
{
    use InteractsWithBus;

    private const string MAIN_LABEL = 'Main inbox';

    private const string SYSTEM_LABEL = 'System';

    /**
     * @param  InboxResolver<Option<Inbox>>  $main
     * @param  InboxResolver<Option<Inbox>>  $system
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(InboxResolver::WITH_NAME, new FixedValue(Inbox::MAIN))]
        private InboxResolver $main,

        #[Optional, Scoped(InboxResolver::WITH_NAME, new FixedValue(Inbox::SYSTEM))]
        private InboxResolver $system,

    ) {}

    /**
     * @return Generator<int, CreateInboxCommand, mixed, void>
     */
    public function handle(InstallInboxesCommand $command): Generator
    {
        $main = $this->main->resolve();
        $system = $this->system->resolve();

        if ($main->isEmpty()) {
            $created = yield from $this->childResult(new CreateInboxCommand(self::MAIN_LABEL));

            $main = InboxResolver::option($created->id)->locked()->resolve();

            $main->get()->bindName(Inbox::MAIN);
        }

        $main->get()->forwardToMembers();

        if ($system->isEmpty()) {
            $created = yield from $this->childResult(new CreateInboxCommand(self::SYSTEM_LABEL));

            InboxResolver::one($created->id)->locked()->resolve()->bindName(Inbox::SYSTEM);
        }
    }
}
