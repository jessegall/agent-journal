<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\FinishChatRemoval;

use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Upload;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ChatRemovalUnfinished;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deletes each inbox of a removed chat with its messages and their uploaded files, and refuses while one of the
 * chat's agents still has a running session, so the job runs again later.
 *
 * @deprecated
 */
final readonly class FinishChatRemovalHandler extends ChatCommandHandler
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('messages', 'uploads')]
        private InboxResolver $inboxes,

        #[Many]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private FileService $files,

    ) {}

    public function handle(FinishChatRemovalCommand $command): void
    {
        if ($this->sessions->ofInboxMembers($command->inboxIds)->running()->exists()) {
            throw ChatRemovalUnfinished::sessionStillRunning();
        }

        foreach ($this->inboxes->byIds($command->inboxIds)->resolve() as $inbox) {
            $this->deleteMessagesOf($inbox);
            $inbox->remove();
        }
    }

    /**
     * Deletes the files uploaded with the inbox's messages, then each message.
     */
    private function deleteMessagesOf(Inbox $inbox): void
    {
        foreach ($inbox->uploads as $upload) {
            $this->deleteUpload($upload);
        }

        foreach ($inbox->messages as $message) {
            $inbox->deleteMessage($message->id);
        }
    }

    private function deleteUpload(Upload $upload): void
    {
        $file = FilePath::in(RootFolder::Uploads, $upload->stored_path);

        $this->files->delete($file);
        $upload->remove();
    }
}
