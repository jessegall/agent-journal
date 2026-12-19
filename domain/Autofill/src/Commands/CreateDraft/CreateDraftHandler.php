<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\CreateDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Autofill\Data\DrafterChatData;
use Domain\Autofill\Models\Draft;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

#[Handles(CreateDraftCommand::class)]
final readonly class CreateDraftHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private ChatApi $chat) {}

    /**
     * Starts the drafter's chat when there is none, creates the draft, and writes the drafter in it.
     */
    public function handle(CreateDraftCommand $command, Actor $actor): Draft
    {
        $chat = $this->chatOf($command, $actor);
        $draft = Draft::create($actor, $chat, $command->data);

        foreach ($chat as $inbox) {
            $this->writeDrafter($inbox->id, $draft);
        }

        return $draft;
    }

    /**
     * The chat the draft is written in: the one the command names while the actor is still in it, or a new chat of the
     * drafter when it requests one.
     *
     * @param  CreateDraftCommand  $command
     * @param  Actor  $actor
     * @return Option<InboxContract>
     */
    private function chatOf(CreateDraftCommand $command, Actor $actor): Option
    {
        $memberChat = $command->chatId->flatMap(
            $this->inboxes->find(?, InboxFilters::forActor($actor)),
        );

        if ($memberChat->isDefined()) {
            return $memberChat;
        }

        foreach ($command->newChat as $drafterChat) {
            return new Some($this->startChat($drafterChat));
        }

        return None::create();
    }

    /**
     * Writes the drafter its prompt in the chat.
     */
    private function writeDrafter(string $inboxId, Draft $draft): void
    {
        $this->inboxes->send($inboxId, $draft->prompt());
    }

    /**
     * Starts the drafter's chat, working in no project, and gives back its inbox.
     */
    private function startChat(DrafterChatData $newChat): InboxContract
    {
        $conversation = $this->chat->createChat(
            $newChat->accountId,
            label: __('autofill.commands.create_draft.drafter'),
            model: $newChat->model,
            effort: $newChat->effort,
        );

        return $conversation->inbox;
    }
}
