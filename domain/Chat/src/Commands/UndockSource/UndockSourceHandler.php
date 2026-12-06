<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockSource;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\DockRequestCheck;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, [new InboxScope(), new PredicateScope('notRemoving')])]

/**
 * Takes the source out of the chat's dock; an entry that is not there, or docks another source, is answered as
 * unavailable.
 */
final readonly class UndockSourceHandler extends ChatCommandHandler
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
        $this->requests->assertReadable($command->source);
        $docked = $chat->dockEntryOf($command->source);

        if ($docked->isEmpty() || $docked->get()->id !== $command->entryId) {
            return DockResult::unavailable();
        }

        $docked->get()->remove();

        return DockResult::of(DockOutcome::Removed, $command->entryId);
    }
}
