<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\CreateDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Autofill\Data\DrafterChatData;
use Domain\Autofill\Models\Draft;
use Domain\Chat\ChatApi;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Handles(CreateDraftCommand::class)]
final readonly class CreateDraftHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private ChatApi $chat) {}

    /**
     * Starts the drafter's chat when there is none, creates the draft, and writes the drafter in it.
     */
    public function handle(CreateDraftCommand $command, Actor $actor): Draft
    {
        $chatId = $this->chatOf($command);
        $draft = Draft::create($actor, $chatId, $command->data);

        foreach ($chatId as $inboxId) {
            $this->writeDrafter($inboxId, $draft);
        }

        return $draft;
    }

    /**
     * The chat the draft is written in: the one the command names, or a new chat of the drafter when it asks for one.
     *
     * @param  CreateDraftCommand  $command
     * @return Option<string>
     */
    private function chatOf(CreateDraftCommand $command): Option
    {
        if ($command->chatId->isDefined()) {
            return $command->chatId;
        }

        foreach ($command->newChat as $drafterChat) {
            return new Some($this->startChat($drafterChat)->id);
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
     * Starts the drafter's chat, working in no project, and gives back its inbox.
     */
    private function startChat(DrafterChatData $newChat): InboxResource
    {
        $data = CreateChatData::from([
            'label' => __('autofill.commands.create_draft.drafter'),
            'model' => $newChat->model,
            'effort' => $newChat->effort,
        ]);

        return $this->chat->createChat($newChat->accountId, $data, None::create(), None::create(), None::create());
    }
}
