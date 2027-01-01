<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

/**
 * Whether a chat can go on without the newer Journal CLI, and what it says in either case.
 */
enum UpdateNeed
{
    case Available;
    case Required;

    /**
     * What stands beside the button that updates.
     */
    public function offerText(): string
    {
        return match ($this) {
            self::Available => __('terminals.chat_notice.newer_files'),
            self::Required => __('terminals.chat_notice.required_files'),
        };
    }

    /**
     * What the chat says while the terminal asks its user.
     */
    public function askingText(): string
    {
        return match ($this) {
            self::Available => __('terminals.chat_notice.asking'),
            self::Required => __('terminals.chat_notice.asking_required'),
        };
    }

    /**
     * What stands above the command that updates.
     */
    public function commandText(): string
    {
        return match ($this) {
            self::Available => __('terminals.chat_notice.ask_with_command'),
            self::Required => __('terminals.chat_notice.ask_with_command_required'),
        };
    }
}
