<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PostChatMessage;

use App\Agents\Contracts\EditorInboxReader;
use App\Bus\Attributes\Atomic;
use App\Bus\Command;
use App\Bus\Concerns\InteractsWithBus;
use App\Messages\Commands\AttachUploads\AttachUploadsCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use App\Support\Data\RecordIdentity;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;

#[Atomic]

/**
 * Keeps each attached file as the sender's upload, sends the message, and gives it the uploads, in one transaction.
 */
final readonly class PostChatMessageHandler extends ChatCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ChatResolver $chat,

        // ----------[ Dependencies ]----------

        private EditorInboxReader $editors,

    ) {}

    /**
     * @return Generator<int, StoreUploadCommand|SendMessageCommand|AttachUploadsCommand|Command<null>, mixed, RecordIdentity>
     */
    public function handle(PostChatMessageCommand $command): Generator
    {
        $inboxId = $command->inboxId;

        $binding = $this->chat->resolve()->editor_binding;

        if ($binding->isDefined()) {
            $binding->get()->assertBoundTo($command->actor());
        }

        $uploadIds = [];

        foreach ($command->files as $file) {
            $upload = yield from $this->childResult(new StoreUploadCommand($file));

            $uploadIds[] = $upload->id;
        }

        $sent = new SendMessageCommand($inboxId, $command->body, $command->targetMessageNumber);

        $message = yield from $this->childResult($sent);

        if ($this->hasUploadIds($uploadIds)) {
            yield new AttachUploadsCommand($inboxId, $message->id, $uploadIds);
        }

        if ($binding->isDefined()) {
            $editor = $binding->get()->editorInbox();
            $admission = $this->editors->messageAdmission($editor, $message->id, $command->editorSaveVersion);

            if ($admission->isDefined()) {
                yield $admission->get();
            }
        }

        return $message;
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasUploadIds(array $ids): bool
    {
        return $ids !== [];
    }
}
