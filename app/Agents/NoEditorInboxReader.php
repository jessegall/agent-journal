<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Support\EditorInbox;
use App\Bus\Command;
use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\None;
use PhpOption\Option;

/** Uses no inbox when script editing is unavailable. 
 * @deprecated
 */
final readonly class NoEditorInboxReader implements EditorInboxReader
{
    public function promptFor(EditorInbox $editor, Message $message): AgentText
    {
        return AgentText::of('core.messages.attention');
    }

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null
    {
        return null;
    }

    /**
     * @return Option<Command<null>>
     */
    public function messageAdmission(
        EditorInbox $editor,
        string|null $messageId = null,
        int|null $saveVersion = null,
    ): Option {
        return None::create();
    }

    /** @param JournalBuilder<Message> $messages */
    public function excludePrivateInboxes(JournalBuilder $messages): void {}

    /** @param Builder<Agent> $agents */
    public function excludeEditors(Builder $agents): void {}
}
