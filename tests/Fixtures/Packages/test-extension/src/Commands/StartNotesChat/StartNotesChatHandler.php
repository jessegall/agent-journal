<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StartNotesChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\StartedChatData;
use Domain\TestExtension\Data\StartNotesChatData;
use Domain\TestExtension\Exceptions\NotesRefused;
use Domain\TestExtension\TestExtensionDomain;

#[Handles(StartNotesChatCommand::class)]
final readonly class StartNotesChatHandler extends CommandHandler
{
    public function __construct(private AccountsApi $accounts, private ChatApi $chats) {}

    /**
     * Starts the chat on the newest account of the actor, with the model it uses for everyday work, and on the profile
     * asked for; refused for an actor without an account.
     */
    public function handle(Actor $actor, StartNotesChatData $data): StartedChatData
    {
        $account = $this->accounts
            ->findFirst(AccountFilters::readyFor($actor->actorId()))
            ->getOrThrow(NotesRefused::withoutAccount());

        $models = $account->provider->models();

        return $this->chats->createChat(
            $account->id,
            __('test_extension.title'),
            $models->everyday()->key(),
            $models->lowestEffort()->key(),
            project: new Some($data->project),
            profile: Option::given($data->profile),
            extensionDomain: new Some(TestExtensionDomain::class),
            listing: new Some($data->listing),
        );
    }
}
