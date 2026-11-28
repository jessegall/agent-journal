<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Models\Access\User;
use App\Support\ActorReference;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\CreateGroupInput;
use Domain\Chat\Support\ChatDirectory;
use Illuminate\Http\RedirectResponse;
use Inertia\ResponseFactory;

/**
 * Starts a chat of the viewer and the users named, under the title, and shows it; the viewer must be allowed to open
 * chats.
 */
final readonly class CreateGroupChatController
{
    /**
     * The flash key of the new chat's inbox id.
     */
    public const string CREATED_CHAT = 'createdInboxId';

    #[Dispatches(StartChatCommand::class)]
    public function __invoke(
        CreateGroupInput $input,
        ChatDirectory $chats,
        CurrentActor $actors,
        CommandBus $commands,
        ResponseFactory $inertia,
    ): RedirectResponse {
        $chats->assertMayCreate();
        $viewer = $actors->actor();

        $users = array_map(
            fn (string $userId) => ActorReference::ofClass(User::class, $userId),
            array_values(array_unique($input->userIds)),
        );

        $others = array_values(array_filter($users, fn (ActorReference $user) => ! $user->isSameAs($viewer)));
        $inboxId = $commands->run(new StartChatCommand([$viewer, ...$others], $input->title));

        return $inertia->flash(self::CREATED_CHAT, $inboxId)->back(303);
    }
}
