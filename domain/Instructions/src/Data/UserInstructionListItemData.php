<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Options\Option;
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
        $number = __('instructions.list_item.number', ['number' => $instruction->number]);

        if ($instruction->status->is(InstructionStatus::Active)) {
            $line = "{$number} · {$instruction->stateLabel()}";

            return self::ofWrittenText($instruction, Icon::Journal, 'instructions.show', $line);
        }

        $line = self::changeLineOf($instruction)
            ->map(static fn (string $change): string => "{$number} · {$change}")
            ->getOrElse($number);

        return self::ofWrittenText($instruction, Icon::Journal, 'instructions.show', $line)
            ->withIconStatus($instruction->status->iconStatus(), $instruction->status->label());
    }

    /**
     * Which instruction a proposal changes; none for any other.
     *
     * @param  UserInstruction  $instruction
     * @return Option<string>
     */
    private static function changeLineOf(UserInstruction $instruction): Option
    {
        return Option::fromValue($instruction->changedInstruction)
            ->map(static fn (UserInstruction $changed): string => __('instructions.list_item.change', [
                'number' => $changed->number,
            ]));
    }
}
