<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Commands\Support\RequiresActiveChat;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\DockRequestCheck;

/**
 * Takes the source out of the chat's dock; an entry that is not there, or docks another source, is answered as
 * unavailable.
 */
final readonly class UndockSourceHandler extends ChatCommandHandler implements RequiresActiveChat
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
        $chat = $this->chat->resolve();
        $chat->assertAttached($command->actor());
        $source = $command->source;
        $entryId = $command->entryId;
        $this->requests->assertReadable($source);
        $docked = $chat->dockEntryOf($source);

        if ($docked->isEmpty() || $docked->get()->id !== $entryId) {
            return DockResult::unavailable();
        }

        $docked->get()->remove();

        return DockResult::of(DockOutcome::Removed, $entryId);
    }
}
