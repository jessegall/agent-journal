<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Accounts\Models\Account;
use App\Agents\Enums\AccessType;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use Domain\Chat\Data\ScriptEditorChatData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class EmbeddedEditorChat
{
    public function __construct(

        private Gate $gate,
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

        return new ChatScrollSubject($binding->chat_id, $binding->id);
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
        if (! $this->gate->allows(AccessType::Read->ability(), Account::class)) {
            return null;
        }

        $profile = ProfileResolver::option($record)->resolve();

        return $profile->map(static fn (Profile $found) => $found->key)->getOrElse(null);
    }
}
