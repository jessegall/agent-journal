<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Instructions\Enums\InstructionStatus;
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
        $line = implode(' · ', array_filter([
            __('instructions.list_item.number', ['number' => $instruction->number]),
            self::changeLineOf($instruction),
            $instruction->stateLabel(),
        ]));

        $item = self::ofWrittenText($instruction, Icon::Book, 'instructions.show', $line);

        if ($instruction->status->is(InstructionStatus::Active)) {
            return $item;
        }

        return $item->withIconStatus($instruction->status->iconStatus(), $instruction->status->label());
    }

    /**
     * Which instruction a proposal changes; empty for any other.
     */
    private static function changeLineOf(UserInstruction $instruction): string
    {
        return $instruction->changedInstruction()->option()
            ->map(static fn (UserInstruction $changed): string => __('instructions.list_item.change', [
                'number' => $changed->number,
            ]))
            ->getOrElse('');
    }
}
