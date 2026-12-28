<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;

/**
 * Writes a message the viewer sends in a chat: one the browser named is written once under its name, however often it
 * comes, and takes the words of each newer version, so a copy that arrives late never undoes a change.
 */
final readonly class ChatMessageSender
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Writes the message, or for a named one that was written already, gives it the words of a newer version.
     */
    public function send(WriteChatMessageRequest $request): void
    {
        foreach ($request->sendKey() as $key) {
            $copy = MessageCopy::keyed($key, $request->revision());

            $this->write($request, new Some($copy));

            return;
        }

        $this->write($request);
    }

    /**
     * Sends what the request holds.
     *
     * @param  WriteChatMessageRequest  $request
     * @param  Option<MessageCopy>  $copy
     */
    private function write(WriteChatMessageRequest $request, Option $copy = new None()): void
    {
        $this->inboxes->send(
            $request->inboxId(),
            $request->body(),
            $request->repliesToMessageId(),
            copy: $copy,
            files: $request->files(),
        );
    }
}
