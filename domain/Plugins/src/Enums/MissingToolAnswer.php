<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

/**
 * Why a call that waited for the copy of its agent ends without an answer of the tool.
 */
enum MissingToolAnswer
{
    case NotStarted;
    case NotSent;
    case TooLarge;
    case Unreadable;
    case ToolFailed;
    case NothingPrinted;

    /**
     * What the agent reads: the reason and what to do.
     */
    public function prompt(): string
    {
        return match ($this) {
            self::NotStarted => __('plugins.prompts.copy.not_started'),
            self::NotSent => __('plugins.prompts.copy.not_sent'),
            self::TooLarge => __('plugins.prompts.copy.too_large'),
            self::Unreadable => __('plugins.prompts.copy.unreadable'),
            self::ToolFailed => __('plugins.prompts.copy.failed'),
            self::NothingPrinted => __('plugins.prompts.copy.nothing_printed'),
        };
    }
}
