<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Actors\ActorReference;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Support\ClosingWordsAdmission;
use App\Agents\Support\EditorInbox;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Time\Contracts\ServerClock;
use Closure;
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorAgentResolver;
use Domain\Scripts\Resolvers\ScriptEditorResolver;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\None;
use PhpOption\Option;

/**
 * Applies the editor's binding and idle deadline to its conversation.
 */
final readonly class ScriptEditorInboxSource implements EditorInboxReader
{
    use InteractsWithBus;

    public function __construct(private ServerClock $clock) {}

    public function currentFor(string $agentId): EditorInbox|null
    {
        $agent = ScriptEditorResolver::option($agentId)->resolve()->getOrElse(null);

        return $this->activeConversation($agent);
    }

    private function activeConversation(ScriptEditor|null $agent = null): EditorInbox|null
    {
        $binding = $agent?->currentScriptEditorBinding;

        if (! $this->isScriptEditorBinding($binding)) {
            return null;
        }

        return $this->conversation($binding);
    }

    /**
     * @return Option<ScriptEditorBinding>
     */
    private function lockedBindingIn(string $inboxId): Option
    {
        $binding = $this->bindingOfInbox($inboxId);

        if (! $this->isScriptEditorBinding($binding)) {
            return None::create();
        }

        $editor = ScriptEditorResolver::one($binding->actor_id)->locked()->resolve();

        if (! $editor->hasScriptEditorBinding($binding->id)) {
            return None::create();
        }

        return Option::fromValue($editor->getScriptEditorBinding($binding->id));
    }

    private function conversation(ScriptEditorBinding $binding): EditorInbox
    {
        return new EditorInbox(
            $binding->chat_id,
            $binding->source_key,
            $binding->id,
            $binding->owningActor()->id,
            $binding->stopped_at !== null,
        );
    }

    public function promptFor(EditorInbox $editor, Message $message): AgentText
    {
        return AgentText::of('scripts.owner_request', [
            'profile' => $editor->subjectKey,
            'inbox' => $message->inbox_id,
            'number' => $message->number,
            'body' => $message->body,
        ]);
    }

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null
    {
        $found = ScriptEditorAgentResolver::forSource($subjectKey, $owner->id)->resolve();

        return $this->activeConversation($found->getOrElse(null));
    }

    /**
     * @return (Closure(string): AfterCommit)|null
     */
    public function admitPost(string $inboxId, ActorReference $sender, int|null $saveVersion = null): Closure|null
    {
        $found = $this->lockedBindingIn($inboxId);

        if ($found->isEmpty()) {
            return null;
        }

        $binding = $found->get();
        $binding->assertBoundTo($sender);

        return fn (string $messageId): AfterCommit => $this->recordPost($binding, $messageId, $saveVersion);
    }

    private function recordPost(
        ScriptEditorBinding $binding,
        string $messageId,
        int|null $saveVersion = null,
    ): AfterCommit {
        $followUp = $this->extendDeadline($binding);

        if ($saveVersion !== null) {
            $binding->allowSave($saveVersion, $messageId);
        }

        return $followUp;
    }

    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission
    {
        $binding = $this->lockedBindingIn($inboxId);

        return $binding->map(fn (ScriptEditorBinding $editor) => $this->admissionOf($editor, $agent))
            ->getOrCall(static fn () => new ClosingWordsAdmission(true));
    }

    private function admissionOf(ScriptEditorBinding $binding, Agent $agent): ClosingWordsAdmission
    {
        if (! self::allowsClosingWords($binding, $agent)) {
            return new ClosingWordsAdmission(false);
        }

        return new ClosingWordsAdmission(true, fn () => $this->extendDeadline($binding));
    }

    private function extendDeadline(ScriptEditorBinding $binding): AfterCommit
    {
        $binding->admitMessage($this->clock->now());
        $stop = StopIdleScriptEditor::forBinding($binding)->delay($binding->due_at);

        return $this->afterCommit($stop);
    }

    public function isPrivateInbox(string $inboxId): bool
    {
        return $this->bindingOfInbox($inboxId) instanceof ScriptEditorBinding;
    }

    /**
     * @param  JournalBuilder<Message>  $messages
     */
    public function excludePrivateInboxes(JournalBuilder $messages): void
    {
        $messages->withoutPrivateEditorInbox();
    }

    public function excludeEditors(Builder $agents): void
    {
        $agents->doesntHave('scriptEditorBindings');
    }

    private function bindingOfInbox(string $inboxId): ScriptEditorBinding|null
    {
        $inbox = InboxResolver::option($inboxId)->resolve()->getOrElse(null);
        $binding = $inbox?->scriptEditor;

        if ($this->isScriptEditorBinding($binding)) {
            return $binding;
        }

        return null;
    }

    /**
     * @phpstan-assert-if-true ScriptEditorBinding $binding
     */
    private function isScriptEditorBinding(mixed $binding): bool
    {
        return $binding instanceof ScriptEditorBinding;
    }

    private static function allowsClosingWords(ScriptEditorBinding $binding, Agent $agent): bool
    {
        return $binding->isOwnedBy(ActorReference::of($agent)) && $binding->removed_at === null;
    }
}
