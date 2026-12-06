<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Accounts\AccountOwnerCheck;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use Domain\Chat\Data\ScriptEditorChatData;

final readonly class EmbeddedEditorChat
{
    public function __construct(
        private CurrentActor $actors,
        private AccountOwnerCheck $access,
        private ScriptEditorChat $editor,
    ) {}

    public function conversation(string $record): ScriptEditorChatData|null
    {
        $profile = $this->profile($record);

        return $profile === null ? null : $this->editor->forProfile($profile);
    }

    public function subject(string $record): ChatScrollSubject|null
    {
        $profile = $this->profile($record);
        $binding = $profile === null ? null : $this->editor->currentBinding($profile);

        return $binding === null ? null : new ChatScrollSubject($binding->inbox_id, $binding->id);
    }

    private function profile(string $record): ProfileKey|null
    {
        if (! $this->access->allows($this->actors->actor())) {
            return null;
        }

        $profile = Profile::query()->whereKey($record)->first();

        return $profile === null ? null : ProfileKey::fromString($profile->key);
    }
}
