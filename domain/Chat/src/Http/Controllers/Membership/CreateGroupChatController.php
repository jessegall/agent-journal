<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Support\IdList;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\CreateGroupInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts a chat of the viewer and the users named, under the title, and shows it.
 *
 * @deprecated
 */
final readonly class CreateGroupChatController
{
    #[DispatchesCommand(StartChatCommand::class)]
    public function __invoke(
        CreateGroupInput $input,
        CurrentActor $actors,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $viewer = $actors->actor();

        $others = $this->otherUsers($viewer, $input->userIds);
        $chat = $commands->run(new StartChatCommand([$viewer, ...$others], $input->title))->get();

        return $redirect->route('chat.show', ['chat' => $chat->id], status: 303);
    }

    /**
     * @param  string|list<string>  ...$requestedIds
     * @return list<ActorReference>
     */
    private function otherUsers(ActorReference $viewer, array|string ...$requestedIds): array
    {
        $flatRequestedIds = IdList::flatten($requestedIds);

        $unique = array_unique($flatRequestedIds);
        $userIds = array_values($unique);

        $users = array_map(
            fn (string $userId) => ActorReference::ofClass(User::class, $userId),
            $userIds,
        );

        $invited = collect($users)->reject(fn (ActorReference $user) => $user->isSameAs($viewer))->all();

        return array_values($invited);
    }
}
