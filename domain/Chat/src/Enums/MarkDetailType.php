<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a detail of a mark holds, by the key it is kept under. Its words are made when it is shown, so a detail stays
 * public or private when they change.
 */
enum MarkDetailType: string
{
    use ComparesSelf;

    case Given = 'given';
    case Result = 'result';
    case Refusal = 'refusal';
    case Failure = 'failure';

    /**
     * The words a reader sees before the detail.
     */
    public function label(): string
    {
        return match ($this) {
            self::Given => __('chat.mark.detail_label'),
            self::Result => __('chat.listeners.mark_tool_use.result_label'),
            self::Refusal => __('chat.listeners.mark_tool_use.result_label'),
            self::Failure => __('chat.listeners.mark_tool_use.result_label'),
        };
    }
}
