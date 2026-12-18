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
use Domain\Chat\ChatApi;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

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
     * @return Option<Inbox>
     */
    private function chatOf(CreateDraftCommand $command, Actor $actor): Option
    {
        $memberChat = $command->chatId->flatMap(
            fn (string $chatId): Option => $this->inboxes->memberInboxOf($actor, $chatId),
        );

        if ($memberChat->isDefined()) {
            return $memberChat;
        }

        foreach ($command->newChat as $drafterChat) {
            return new Some($this->inboxes->findOrFail($this->startChat($drafterChat)));
        }

        return None::create();
    }

    /**
     * Writes the drafter its prompt in the chat.
     */
    private function writeDrafter(string $inboxId, Draft $draft): void
    {
        $data = CreateMessageData::from(['body' => $draft->prompt()]);

        $this->inboxes->createMessage($inboxId, $data);
    }

    /**
     * Starts the drafter's chat, working in no project, and gives back the id of its inbox.
     */
    private function startChat(DrafterChatData $newChat): string
    {
        $data = CreateChatData::from([
            'label' => __('autofill.commands.create_draft.drafter'),
            'model' => $newChat->model,
            'effort' => $newChat->effort,
        ]);

        return $this->chat->createChat($newChat->accountId, $data, None::create(), None::create(), None::create());
    }
}
