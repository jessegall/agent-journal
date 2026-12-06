<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockProjectedSource;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Resolvers\ChatResolver;

final readonly class DockProjectedSourceHandler extends ChatCommandHandler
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
    public function handle(DockProjectedSourceCommand $command): string
    {
        $source = $command->source;
        $chat = $this->chat->resolve();
        $docked = $chat->dockEntryOf($source);

        if ($docked->isDefined()) {
            return $docked->get()->id;
        }

        $owner = ProjectOwner::fromKey($command->projectKey);
        $entry = DockEntry::create($chat, $source, $owner, $command->assignedBy);

        return $entry->id;
    }
}
