<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockSource;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Commands\Support\RequiresActiveChat;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\DockRequestCheck;

/**
 * Docks the source in the chat, or answers the entry it has there already; the locked chat keeps two docks of one
 * source to one row.
 */
final readonly class DockSourceHandler extends ChatCommandHandler implements RequiresActiveChat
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
        $source = $command->source;
        $actor = $command->actor();
        $chat = $this->chat->resolve();
        $chat->assertAttached($actor);
        $this->requests->assertReadable($source, $command->presentation);
        $docked = $chat->dockEntryOf($source);

        if ($docked->isDefined()) {
            return DockResult::of(DockOutcome::Present, $docked->get()->id);
        }

        $owner = $this->requests->ownerOf($source);
        $entry = DockEntry::create($chat, $source, $owner, $actor, $command->presentation);

        return DockResult::of(DockOutcome::Added, $entry->id);
    }
}
