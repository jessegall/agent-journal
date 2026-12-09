<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockSource;

use App\Actors\ActorReference;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Contracts\ActiveChatHandler;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Domain\Chat\Support\DockRequestValidator;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]

/**
 * Docks the source in the chat, or answers the entry it has there already; the locked chat keeps two docks of one
 * source to one row.
 */
final readonly class DockSourceHandler extends ChatCommandHandler implements ActiveChatHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(ChatResolver::WITHOUT_SCRIPT_EDITOR)]
        private ChatResolver $chat,

        // ----------[ Dependencies ]----------

        private DockRequestValidator $requests,

    ) {}

    public function handle(DockSourceCommand $command): DockResult
    {
        $source = $command->source;
        $actor = $command->actor();

        $chat = $this->chat->resolve();

        $this->requests->assertReadable($chat->loadMissing('activeMembers')->asResource(), $source, $command->presentation);

        return $this->dockEntry($chat, $command, $actor);
    }

    private function dockEntry(Chat $chat, DockSourceCommand $command, ActorReference $actor): DockResult
    {
        $source = $command->source;

        $docked = $chat->dockEntryOf($source);

        if ($docked->isDefined()) {
            return DockResult::of(DockOutcome::Present, $docked->get()->id);
        }

        $entry = $chat->dock($source, $actor, $command->presentation);

        return DockResult::of(DockOutcome::Added, $entry->id);
    }
}
