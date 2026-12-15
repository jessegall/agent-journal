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
        $chatId = $command->chatId;

        $newChat = $chatId->isEmpty() ? $command->newChat : None::create();

        foreach ($newChat as $drafterChat) {
            $chat = $this->startChat($drafterChat);

            $chatId = new Some($chat->id);
        }

        $draft = Draft::create($actor, $chatId, $command->data);

        foreach ($chatId as $inboxId) {
            $data = CreateMessageData::from(['body' => $draft->prompt()]);

            $this->inboxes->createMessage($inboxId, $data);
        }

        return $draft;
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

        return $this->chat->createChat(
            $newChat->accountId,
            $data,
            None::create(),
            None::create(),
            None::create(),
        );
    }
}
