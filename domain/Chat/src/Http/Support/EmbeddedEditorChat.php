<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Accounts\Models\Account;
use App\Agents\Dtos\EditorConversation;
use App\Agents\Enums\AccessType;
use App\Sessions\Contracts\ProfileRepository;
use Domain\Chat\Data\ScriptEditorChatData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class EmbeddedEditorChat
{
    public function __construct(

        private Gate $gate,
        private ScriptEditorChat $editor,
        private ProfileRepository $profiles,

    ) {}

    public function conversation(string $record): ScriptEditorChatData|null
    {
        $profile = $this->profile($record);

        if ($profile === null) {
            return null;
        }

        return $this->editor->forProfile($profile);
    }

    public function subject(string $record): ChatScrollSubject|null
    {
        $binding = $this->binding($record);

        if ($binding === null) {
            return null;
        }

        return new ChatScrollSubject($binding->inboxId, $binding->placementId);
    }

    private function binding(string $record): EditorConversation|null
    {
        $profile = $this->profile($record);

        if ($profile === null) {
            return null;
        }

        return $this->editor->currentBinding($profile);
    }

    private function profile(string $record): string|null
    {
        if (! $this->gate->allows(AccessType::Read->ability(), Account::class)) {
            return null;
        }

        return $this->profiles->keyOf($record);
    }
}
