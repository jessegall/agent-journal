<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Http\Enums\Icon;

/**
 * What an actor is doing, as a chat mark shows it.
 */
enum ChatMarkType: string
{
    case Working = 'working';
    case Using = 'using';
    case Done = 'done';
    case Failed = 'failed';
    case Activity = 'activity';
    case Stopped = 'stopped';
    case Question = 'question';

    /**
     * The icon a mark of this type shows in the chat.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Working => Icon::Activity,
            self::Using => Icon::Command,
            self::Done => Icon::Done,
            self::Failed => Icon::Restart,
            self::Activity => Icon::Activity,
            self::Stopped => Icon::Stop,
            self::Question => Icon::Question,
        };
    }

    /**
     * Whether a chat whose newest mark is of this type has its agent at work.
     */
    public function isWorking(): bool
    {
        return $this === self::Working || $this === self::Using;
    }
}
