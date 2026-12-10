<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Support\EditorInbox;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\Data\ScriptEditorChatData;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * @deprecated
 */
final readonly class ScriptEditorChat
{
    public function __construct(

        private EditorInboxReader $editors,
        private CurrentActor $actors,
        private UrlGenerator $urls,

    ) {}

    public function currentBinding(string $profile): EditorInbox|null
    {
        $owner = $this->actors->actor();
        $binding = $this->editors->currentForSubject($profile, $owner);

        if (! $this->isHeldBy($binding, $owner)) {
            return null;
        }

        return $binding;
    }

    /**
     * The editor chat's addresses and place; its conversation is read from the props of its own chat.
     */
    public function forProfile(string $profile): ScriptEditorChatData
    {
        $binding = $this->currentBinding($profile);
        $start = $this->urls->route('chat.script-editor.start', ['profile' => $profile], false);

        if ($binding === null) {
            return ScriptEditorChatData::from([
                'startAddress' => $start,
                'replaceAddress' => null,
                'removeAddress' => null,
                'isStopped' => false,
            ]);
        }

        $position = [
            'profile' => $profile,
            'placement' => $binding->bindingId,
        ];

        return ScriptEditorChatData::from([
            'startAddress' => $start,
            'replaceAddress' => $this->urls->route('chat.script-editor.replace', $position, false),
            'removeAddress' => $this->urls->route('chat.script-editor.remove', $position, false),
            'isStopped' => $binding->isStopped,
            'position' => $binding->bindingId,
        ]);
    }

    /**
     * Whether the binding is there and its owner is still an active member of its inbox.
     *
     * @phpstan-assert-if-true !null $binding
     */
    private function isHeldBy(EditorInbox|null $binding, ActorReference $owner): bool
    {
        return $binding !== null && InboxResolver::one($binding->inboxId)->resolve()->hasActiveMember($owner);
    }
}
