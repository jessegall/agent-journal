<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\FinishChatRemoval;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Upload;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ChatRemovalUnfinished;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, new PredicateScope('withIds', new Bind('inboxIds')))]

#[Scoped(AgentSession::class, new PredicateScope('ofAgents', new Bind('agentIds')))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::EngineCleanup, 'chat removal')]

/**
 * Deletes each inbox of a removed chat with its messages and their uploaded files, and refuses while one of the
 * chat's agents still has a running session, so the job runs again later.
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
        if ($this->sessions->running()->exists()) {
            throw ChatRemovalUnfinished::sessionStillRunning();
        }

        foreach ($this->inboxes->resolve() as $inbox) {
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
