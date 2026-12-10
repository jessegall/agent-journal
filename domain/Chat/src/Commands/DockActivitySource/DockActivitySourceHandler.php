<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockActivitySource;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * @deprecated
 */
final readonly class DockActivitySourceHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ChatResolver $chat,

    ) {}

    /**
     * Docks the source in the locked chat, or answers the entry it has there already, kept as it was.
     */
    public function handle(DockActivitySourceCommand $command): DockEntry
    {
        $source = $command->source;

        $chat = $this->chat->forInbox($command->inboxId)->resolve();

        return $chat->dockEntryOf($source)->getOrCall(
            static fn (): DockEntry => $chat->dock($source, $command->assignedBy),
        );
    }
}
