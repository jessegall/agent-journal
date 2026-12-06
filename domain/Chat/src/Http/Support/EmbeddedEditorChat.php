<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Accounts\AccountOwnerCheck;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Data\ScriptEditorChatData;

final readonly class EmbeddedEditorChat
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private AccountOwnerCheck $access,
        private ScriptEditorChat $editor,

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

        return new ChatScrollSubject($binding->inbox_id, $binding->id);
    }

    private function binding(string $record): ScriptEditorBinding|null
    {
        $profile = $this->profile($record);

        if ($profile === null) {
            return null;
        }

        return $this->editor->currentBinding($profile);
    }

    private function profile(string $record): ProfileKey|null
    {
        if (! $this->access->allows($this->actors->actor())) {
            return null;
        }

        $profile = $this->profile->option($record)->resolve();

        return $profile->map(static fn (Profile $found) => $found->key)->getOrElse(null);
    }
}
