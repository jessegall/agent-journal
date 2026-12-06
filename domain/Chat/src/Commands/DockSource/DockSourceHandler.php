<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockSource;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\DockRequestCheck;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, [new InboxScope(), new PredicateScope('notRemoving')])]

/**
 * Docks the source in the chat, or answers the entry it has there already; the locked chat keeps two docks of one
 * source to one row.
 */
final readonly class DockSourceHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('activeMembers')]
        private ChatResolver $chat,

        // ----------[ Dependencies ]----------

        private DockRequestCheck $requests,

    ) {}

    public function handle(DockSourceCommand $command): DockResult
    {
        $chat = $this->chat->resolve();
        $chat->assertAttached($command->actor());
        $this->requests->assertReadable($command->source, $command->presentation);
        $docked = $chat->dockEntryOf($command->source);

        if ($docked->isDefined()) {
            return DockResult::of(DockOutcome::Present, $docked->get()->id);
        }

        $owner = $this->requests->ownerOf($command->source);
        $entry = DockEntry::create($chat, $command->source, $owner, $command->presentation, $command->actor());

        return DockResult::of(DockOutcome::Added, $entry->id);
    }
}
