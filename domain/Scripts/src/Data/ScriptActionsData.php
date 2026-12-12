<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * A script's actions, in its list item's menu, built from the model.
 */
final class ScriptActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this script?';

    private const string DELETED = 'Script deleted.';

    /**
     * Deleting the script, once it is confirmed.
     */
    public static function fromScript(Script $script): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteScriptCommand::class,
            $script->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
