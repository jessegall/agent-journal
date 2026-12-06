<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\CreateGroupInput;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts a chat of the viewer and the users named, under the title, and shows it; the viewer must be allowed to open
 * chats.
 */
final readonly class CreateGroupChatController
{
    #[DispatchesCommand(StartChatCommand::class)]
    public function __invoke(
        CreateGroupInput $input,
        ChatCatalogue $chats,
        CurrentActor $actors,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $chats->assertCanCreate();
        $viewer = $actors->actor();

        $others = $this->otherUsers($input->userIds, $viewer);
        $inboxId = $commands->run(new StartChatCommand([$viewer, ...$others], $input->title))->get();

        return $redirect->route('chat.show', ['chat' => $inboxId], status: 303);
    }

    /**
     * @param  list<string>  $requestedIds
     * @return list<ActorReference>
     */
    private function otherUsers(array $requestedIds, ActorReference $viewer): array
    {
        $unique = array_unique($requestedIds);
        $userIds = array_values($unique);

        $users = array_map(
            fn (string $userId) => ActorReference::ofClass(User::class, $userId),
            $userIds,
        );

        $invited = collect($users)->reject(fn (ActorReference $user) => $user->isSameAs($viewer))->all();

        return array_values($invited);
    }
}
