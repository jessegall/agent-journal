<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Options\Option;
use App\Http\Data\Help\ToolFieldData;

/**
 * Whether fields are those a tool takes or those it gives back.
 */
enum ToolFieldUse
{
    case Call;
    case Answer;

    /**
     * The words beside a field: that a call needs it, or that an answer may come without it; none for any other.
     *
     * @param  bool  $isRequired
     * @return Option<string>
     */
    public function markOf(bool $isRequired): Option
    {
        return match ($this) {
            self::Call => Option::when($isRequired, __('core.http.help.tool_field.required')),
            self::Answer => Option::when(! $isRequired, __('core.http.help.tool_field.may_miss')),
        };
    }

    /**
     * The fields in the order a reader needs them: those every call gives before the others, and an answer as it comes.
     *
     * @param  list<ToolFieldData>  $fields
     * @return list<ToolFieldData>
     */
    public function inOrder(array $fields): array
    {
        if ($this === self::Answer) {
            return $fields;
        }

        usort(
            $fields,
            static fn (ToolFieldData $first, ToolFieldData $second): int => $second->isInEveryCall()
                <=> $first->isInEveryCall(),
        );

        return $fields;
    }
}
