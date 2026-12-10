<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\RequestKey;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Chat\Commands\PostChatMessage\PostChatMessageCommand;
use Domain\Chat\Data\MessageInput;
use Illuminate\Http\RedirectResponse;

/**
 * Sends the composer's message into the chat the window showed, with the files attached to it, as a reply when it
 * names the message it answers; an agent of the chat with a session runs on it.
 *
 * @deprecated
 */
final readonly class SendMessageController
{
    #[DispatchesCommand(PostChatMessageCommand::class)]
    public function __invoke(
        MessageInput $input,
        CommandBus $commands,
        PageActionResponder $responses,
        RequestKey $requestKey,
    ): RedirectResponse {
        $message = $commands->run(new PostChatMessageCommand(
            $input->inboxId,
            $input->body,
            $input->targetMessageNumber,
            $input->incomingFiles(),
            $input->editorSaveVersion,
        ))->get();

        return $responses->backWith('chatSendReceipt', ['key' => $requestKey->key(), 'messageId' => $message->id]);
    }
}
