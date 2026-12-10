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
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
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

        #[Optional]
        private InboxResolver $main,

        #[Optional]
        private InboxResolver $system,

    ) {}

    /**
     * @return Generator<int, CreateInboxCommand, mixed, void>
     */
    public function handle(InstallInboxesCommand $command): Generator
    {
        $main = $this->main->withName('main')->resolve();
        $system = $this->system->withName('system')->resolve();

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
