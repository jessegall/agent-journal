<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\RecordActionsData;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * A script's actions in its list item's menu and on its reader, built from the model.
 */
final class ScriptActionsData extends RecordActionsData
{
    private const string RENAME = 'Rename';

    private const string DELETE_QUESTION = 'Delete this script?';

    private const string DELETED = 'Script deleted.';

    /**
     * Renaming the script, then deleting it.
     */
    public static function fromScript(Script $script): self
    {
        $url = route('scripts.update', $script->id);
        $rename = CreationFormData::rename('scripts.rename', $script->name, 'name', $url);

        return self::of([])
            ->withForm(self::RENAME, $rename)
            ->withDelete(DeleteScriptCommand::class, $script->id, self::DELETE_QUESTION, self::DELETED);
    }
}
