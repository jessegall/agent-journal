<?php

declare(strict_types=1);

namespace Domain\Autofill\Commands\CreateDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Autofill\Data\DrafterChatData;
use Domain\Autofill\Models\Draft;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Generator;
use PhpOption\None;
use PhpOption\Some;

#[Handles(CreateDraftCommand::class)]
final readonly class CreateDraftHandler extends CommandHandler
{
    /**
     * The label of the drafter's chat.
     */
    private const string DRAFTER = 'Drafter';

    /**
     * Starts the drafter's chat when there is none, creates the draft, and writes the drafter after the commit.
     */
    public function handle(CreateDraftCommand $command, Actor $actor): Generator
    {
        $chatId = $command->chatId;

        $newChat = $chatId->isEmpty() ? $command->newChat : None::create();

        foreach ($newChat as $drafterChat) {
            $chat = yield $this->atomic(self::chatSteps($command->authenticatedActorId, $drafterChat));

            $chatId = new Some($chat->id);
        }

        $draft = Draft::create($actor, $command->data, $chatId);

        foreach ($chatId as $inboxId) {
            $data = CreateMessageData::from(['body' => $draft->prompt()]);

            yield new CreateMessageCommand($command->authenticatedActorId, $inboxId, $data, None::create());
        }

        return $draft;
    }

    /**
     * The step that starts the drafter's chat, working in no project.
     */
    private static function chatSteps(string $authenticatedActorId, DrafterChatData $newChat): Generator
    {
        $data = CreateChatData::from([
            'label' => self::DRAFTER,
            'model' => $newChat->model,
            'effort' => $newChat->effort,
        ]);

        return yield new CreateChatCommand($authenticatedActorId, $newChat->accountId, $data, None::create());
    }
}
