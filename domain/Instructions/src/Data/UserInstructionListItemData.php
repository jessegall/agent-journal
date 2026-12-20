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
        return self::ofWrittenText($instruction, Icon::Book, 'instructions.show', $instruction->stateLabel());
    }
}
