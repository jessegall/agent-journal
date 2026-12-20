<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Instructions\Models\UserInstruction;

/**
 * A piece of instructions as an item of its list, built from the model.
 */
final class UserInstructionListItemData extends ListPageItemData
{
    /**
     * The piece with whether agents read it.
     */
    public static function fromUserInstruction(UserInstruction $instruction): ListPageItemData
    {
        $href = route('instructions.show', $instruction->id);

        return self::of($instruction->id, $instruction->shownTitle(), Icon::Book, $href)
            ->withLine(self::lineOf($instruction));
    }

    /**
     * What stands below its name: that it is a draft, or what it is.
     */
    private static function lineOf(UserInstruction $instruction): string
    {
        if ($instruction->isDraft()) {
            return __('core.editor.draft_line');
        }

        return $instruction->stateLabel();
    }
}
