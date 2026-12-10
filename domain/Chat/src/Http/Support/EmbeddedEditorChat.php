<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Agents\Support\EditorInbox;
use App\Deprecated\Sessions\Contracts\ProfileSettingsReader;

/**
 * @deprecated
 */
final readonly class EmbeddedEditorChat
{
    public function __construct(

        private ScriptEditorChat $editor,
        private ProfileSettingsReader $profiles,

    ) {}

    public function subject(string $record): ChatScrollSubject|null
    {
        $binding = $this->binding($record);

        if ($binding === null) {
            return null;
        }

        return new ChatScrollSubject($binding->inboxId, $binding->bindingId);
    }

    private function binding(string $record): EditorInbox|null
    {
        $profile = $this->profile($record);

        if ($profile === null) {
            return null;
        }

        return $this->editor->currentBinding($profile);
    }

    private function profile(string $record): string|null
    {
        return $this->profiles->keyOf($record);
    }
}
