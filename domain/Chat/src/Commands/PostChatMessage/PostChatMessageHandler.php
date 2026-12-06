<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PostChatMessage;

use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Messages\Commands\AttachUploads\AttachUploadsCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Keeps each attached file as the sender's upload, sends the message, and gives it the uploads, in one transaction.
 */
#[AtomicChildren('A message and the files sent with it are kept together or not at all.')]
final readonly class PostChatMessageHandler extends ChatCommandHandler
{
    /**
     * @param  ScriptEditorBindingResolver<ScriptEditorBinding>  $binding
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ScriptEditorBindingResolver $binding,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        private Dispatcher $jobs,

    ) {}

    /**
     * @return Generator<int, StoreUploadCommand|SendMessageCommand|AttachUploadsCommand, string, string>
     */
    public function handle(PostChatMessageCommand $command): Generator
    {
        $binding = $this->editorBindingOf($command);

        $uploadIds = [];

        foreach ($command->files as $file) {
            $uploadIds[] = (yield from Child::run(new StoreUploadCommand($file)))->get();
        }

        $messageId = (yield from Child::run(new SendMessageCommand($command->inboxId, $command->body, $command->targetMessageNumber)))->get();

        if ($uploadIds !== []) {
            yield new AttachUploadsCommand($messageId, $uploadIds);
        }

        if ($binding !== null) {
            $binding->admitMessage($this->clock->now());

            if ($command->editorSaveVersion !== null) {
                $binding->allowSave($command->editorSaveVersion, $messageId);
            }

            $this->jobs->dispatch(new StopIdleScriptEditor($binding->id, $binding->generation)->delay($binding->due_at));
        }

        return $messageId;
    }

    private function editorBindingOf(PostChatMessageCommand $command): ScriptEditorBinding|null
    {
        $found = $this->binding->forInbox($command->inboxId)->optional()->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $binding = $found->get();

        $actor = $command->dispatchedBy();
        $owner = ActorReference::forUser($binding->owner_id);

        if ($binding->removed_at !== null || ! $actor->isSameAs($owner)) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }

        return $binding;
    }
}
