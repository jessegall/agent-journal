<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PostChatMessage;

use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Results\AfterCommit;
use App\Messages\Commands\AttachUploads\AttachUploadsCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use App\Profiles\Jobs\StopIdleScriptEditor;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Agent::class, new PredicateScope('editsScriptInInbox', new Bind('inboxId')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Keeps each attached file as the sender's upload, sends the message, and gives it the uploads, in one transaction.
 */
final readonly class PostChatMessageHandler extends ChatCommandHandler
{
    /**
     * @param  AgentResolver<Option<Agent>>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('scriptEditorBinding')]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, StoreUploadCommand|SendMessageCommand|AttachUploadsCommand|AfterCommit, mixed, RecordIdentity>
     */
    public function handle(PostChatMessageCommand $command): Generator
    {
        $editors = $this->agent->resolve();

        $editor = $editors->flatMap(static fn (Agent $agent) => Option::fromValue($agent->scriptEditorBinding));

        if ($editor->isDefined()) {
            $editor->get()->assertBoundTo($command->actor());
        }

        $uploadIds = [];

        foreach ($command->files as $file) {
            $upload = yield from Child::result(new StoreUploadCommand($file));

            $uploadIds[] = $upload->id;
        }

        $message = yield from Child::result(new SendMessageCommand($command->inboxId, $command->body, $command->targetMessageNumber));

        if ($uploadIds !== []) {
            yield new AttachUploadsCommand($message->id, $uploadIds);
        }

        if ($editor->isDefined()) {
            $this->admit($editor->get(), $command, $message->id);

            yield AfterCommit::job($this->idleStopOf($editor->get()));
        }

        return $message;
    }

    /**
     * Counts the message for the script editor it was posted in, and lets it save the version the message names.
     */
    private function admit(ScriptEditorBinding $editor, PostChatMessageCommand $command, string $messageId): void
    {
        $editor->admitMessage($this->clock->now());

        if ($command->editorSaveVersion !== null) {
            $editor->allowSave($command->editorSaveVersion, $messageId);
        }
    }

    /**
     * The job that stops the editor once it has been idle until its due time.
     */
    private function idleStopOf(ScriptEditorBinding $editor): StopIdleScriptEditor
    {
        return StopIdleScriptEditor::forBinding($editor);
    }
}
