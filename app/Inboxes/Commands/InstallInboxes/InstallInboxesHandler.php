<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\FixedValue;
use PhpOption\Option;

/**
 * Binds the journal's built-in inboxes to their names: the main inbox, which forwards to its members, and the system
 * inbox; an inbox already bound to its name is kept, and the main inbox forwards either way.
 */
final readonly class InstallInboxesHandler implements CommandHandler
{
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

    public function handle(InstallInboxesCommand $command): void
    {
        $main = $this->main->resolve();
        $system = $this->system->resolve();

        $mainInbox = self::mainInboxOf($main);

        $mainInbox->forwardToMembers();

        if ($system->isEmpty()) {
            self::installNamed(Inbox::SYSTEM, 'System');
        }
    }

    /**
     * The main inbox: the one bound to its name, or a new one.
     *
     * @param  Option<Inbox>  $main
     */
    private static function mainInboxOf(Option $main): Inbox
    {
        if ($main->isDefined()) {
            return $main->get();
        }

        return self::installNamed(Inbox::MAIN, 'Main inbox');
    }

    /**
     * A new ordinary inbox bound to the name.
     */
    private static function installNamed(string $name, string $label): Inbox
    {
        $inbox = Inbox::create($label);
        $inbox->bindName($name);

        return $inbox;
    }
}
