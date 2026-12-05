<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script;

use App\Http\Pages\Profiles\Script\Contracts\ScriptEditorConversationContribution;
use App\Profiles\Data\ProfileKey;
use Spatie\LaravelData\Optional;

final readonly class EmptyScriptEditorConversation implements ScriptEditorConversationContribution
{
    public function panel(): Optional
    {
        return Optional::create();
    }

    public function panelLabel(): string
    {
        return '';
    }

    public function conversation(ProfileKey $profile): Optional
    {
        return Optional::create();
    }
}
