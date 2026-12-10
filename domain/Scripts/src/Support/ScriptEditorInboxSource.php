<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\AgentText;
use App\Agents\Support\EditorInbox;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Messages\Models\Message;
use Domain\Scripts\Commands\AdmitEditorMessage\AdmitEditorMessageCommand;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorAgentResolver;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What the Scripts domain adds to an editor's inbox: its prompt, the editor's chat of a script and the command that
 * keeps its binding alive.
 *
 * @deprecated
 */
final readonly class ScriptEditorInboxSource implements EditorInboxReader
{
    public function promptFor(EditorInbox $editor, Message $message): AgentText
    {
        $canonicalInbox = strtoupper($message->inbox_id);

        return AgentText::of('scripts.owner_request', [
            'profile' => $editor->subjectKey,
            'inbox' => $canonicalInbox,
            'number' => $message->number,
            'body' => $message->body,
        ]);
    }

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null
    {
        $found = ScriptEditorAgentResolver::forSource($subjectKey, $owner->id)->resolve();

        return $found->flatMap($this->currentBindingOf(...))->map($this->editorInboxOf(...))->getOrElse(null);
    }

    /**
     * @return Option<Command<null>>
     */
    public function messageAdmission(
        EditorInbox $editor,
        string|null $messageId = null,
        int|null $saveVersion = null,
    ): Option {
        $admission = new AdmitEditorMessageCommand($editor->agentId, $editor->bindingId, $messageId, $saveVersion);

        return new Some($admission);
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

    /**
     * @return Option<ScriptEditorBinding>
     */
    private function currentBindingOf(ScriptEditor $editor): Option
    {
        return Option::fromValue($editor->currentScriptEditorBinding);
    }

    private function editorInboxOf(ScriptEditorBinding $binding): EditorInbox
    {
        return $binding->editorInbox();
    }
}
