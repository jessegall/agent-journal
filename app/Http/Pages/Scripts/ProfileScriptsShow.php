<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Pages\Page;
use App\Http\Pages\Scripts\Partials\ScriptEditorPart;
use App\Profiles\Data\ProfileScriptData;

/**
 * One profile's shared script draft in its editor: the head names the profile, and the editor part highlights,
 * completes, checks and saves the text at the revision it read.
 */
final readonly class ProfileScriptsShow extends Page
{
    public function of(ProfileScriptData $script): LayoutTree
    {
        return DetailPage::build()->title("Script of {$script->draft->profile}")->finish()
            ->withStanding(LayoutPartData::build()
                ->asNative()
                ->key('editor')
                ->native(ScriptEditorPart::from(['key' => 'script-editor-part', 'props' => $script]))
                ->finish())
            ->headed();
    }
}
