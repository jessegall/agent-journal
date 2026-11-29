<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Profiles\Data\ProfileScriptData;
use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\DetailPage;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\LayoutPartData;

/**
 * One profile's shared script draft in its editor: the head names the profile, and the editor part highlights,
 * completes, checks and saves the text at the revision it read.
 */
final readonly class ProfileScriptsShow extends ScriptsPage
{
    public function of(ProfileScriptData $script): DeclaredLayoutData
    {
        return DetailPage::build()->title("Script of {$script->draft->profile}")->finish()
            ->withStanding(LayoutPartData::build()
                ->asNative()
                ->key('editor')
                ->native(LayoutNativeData::build()->component('scripts/ScriptEditorPart')->props($script)->finish())
                ->finish())
            ->headed();
    }
}
