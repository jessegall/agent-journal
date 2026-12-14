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
use Generator;
use PhpOption\None;
use PhpOption\Some;

#[Handles(CreateDraftCommand::class)]
final readonly class CreateDraftHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private ChatApi $chat) {}

    /**
     * Starts the drafter's chat when there is none, creates the draft, and writes the drafter after the commit.
     */
    public function handle(CreateDraftCommand $command, Actor $actor): Generator
    {
        $chatId = $command->chatId;

        $newChat = $chatId->isEmpty() ? $command->newChat : None::create();

        foreach ($newChat as $drafterChat) {
            $chat = yield $this->atomic($this->chatSteps($drafterChat));

            $chatId = new Some($chat->id);
        }

        $draft = Draft::create($actor, $chatId, $command->data);

        foreach ($chatId as $inboxId) {
            $data = CreateMessageData::from(['body' => $draft->prompt()]);

            yield $this->inboxes->createMessageCommand($inboxId, $data, None::create());
        }

        return $draft;
    }

    /**
     * The step that starts the drafter's chat, working in no project.
     */
    private function chatSteps(DrafterChatData $newChat): Generator
    {
        $data = CreateChatData::from([
            'label' => __('autofill.commands.create_draft.drafter'),
            'model' => $newChat->model,
            'effort' => $newChat->effort,
        ]);

        return yield $this->chat->createChatCommand(
            $newChat->accountId,
            $data,
            None::create(),
            None::create(),
            None::create(),
        );
    }
}
