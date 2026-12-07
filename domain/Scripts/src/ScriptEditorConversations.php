<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Agents\Contracts\EditorConversations;
use App\Agents\Dtos\ClosingWordsAdmission;
use App\Agents\Dtos\EditorConversation;
use App\Agents\Models\Agent;
use App\Bus\Results\AfterCommit;
use App\Support\Time\Contracts\ServerClock;
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorBindingResolver;
use Illuminate\Database\Eloquent\Builder;

/** Applies the editor's binding and idle deadline to its conversation. */
final readonly class ScriptEditorConversations implements EditorConversations
{
    public function __construct(private ServerClock $clock) {}

    public function currentFor(string $agentId): EditorConversation|null
    {
        $binding = ScriptEditorBindingResolver::currentForAgent($agentId)->optional()->resolve();

        return $binding->map($this->conversation(...))->getOrElse(null);
    }

    private function conversation(ScriptEditorBinding $binding): EditorConversation
    {
        return new EditorConversation($binding->chat_id, $binding->profile_key);
    }

    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission
    {
        $binding = ScriptEditorBindingResolver::forInbox($inboxId)->locked()->optional()->resolve();

        return $binding->map(fn (ScriptEditorBinding $editor) => $this->admissionOf($editor, $agent))
            ->getOrCall(static fn () => new ClosingWordsAdmission(true));
    }

    private function admissionOf(ScriptEditorBinding $binding, Agent $agent): ClosingWordsAdmission
    {
        if ($binding->agent_id !== $agent->id || $binding->removed_at !== null) {
            return new ClosingWordsAdmission(false);
        }

        return new ClosingWordsAdmission(true, fn () => $this->extendDeadline($binding));
    }

    private function extendDeadline(ScriptEditorBinding $binding): AfterCommit
    {
        $binding->admitMessage($this->clock->now());
        $stop = new StopIdleScriptEditor($binding->id, $binding->generation)->delay($binding->due_at);

        return AfterCommit::job($stop);
    }

    public function isPrivateInbox(string $inboxId): bool
    {
        return ScriptEditorBindingResolver::isEditorInbox($inboxId)->resolve();
    }

    /** @return Builder<ScriptEditorBinding> */
    public function privateInboxes(): Builder
    {
        return ScriptEditorBindingResolver::inboxIds()->resolve();
    }
}
