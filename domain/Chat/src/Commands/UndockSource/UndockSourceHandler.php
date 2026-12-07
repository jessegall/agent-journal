<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Contracts\ActiveChatHandler;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\DockRequestCheck;
use PhpOption\Option;

/**
 * Takes the source out of the chat's dock; an entry that is not there, or docks another source, is answered as
 * unavailable.
 */
final readonly class UndockSourceHandler extends ChatCommandHandler implements ActiveChatHandler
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

    public function handle(UndockSourceCommand $command): DockResult
    {
        $chat = $this->attachedChat($command);
        $entryId = $command->entryId;
        $docked = $this->readableEntry($chat, $command);

        if ($docked->isEmpty() || $docked->get()->id !== $entryId) {
            return DockResult::unavailable();
        }

        $chat->undock($entryId);

        return DockResult::of(DockOutcome::Removed, $entryId);
    }

    private function attachedChat(UndockSourceCommand $command): Chat
    {
        $chat = $this->chat->resolve();
        $chat->assertAttached($command->actor());

        return $chat;
    }

    /**
     * The chat's dock entry of the command's source, which the actor may read; none when it is not docked.
     *
     * @return Option<DockEntry>
     */
    private function readableEntry(Chat $chat, UndockSourceCommand $command): Option
    {
        $source = $command->source;
        $this->requests->assertReadable($source);

        return $chat->dockEntryOf($source);
    }
}
