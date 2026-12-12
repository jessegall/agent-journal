<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Scripts\Models\Script;

/**
 * A script as an item of its list, built from the model.
 */
final class ScriptListItemData extends ListPageItemData
{
    /**
     * The script as an item of the scripts list.
     */
    public static function fromScript(Script $script): ListPageItemData
    {
        $href = route('scripts.show', $script->id);

        return self::of($script->id, $script->name, Icon::Command, $href);
    }
}
