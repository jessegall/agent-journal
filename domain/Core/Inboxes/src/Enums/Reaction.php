<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The reactions an actor can give a message, each an emoji.
 */
enum Reaction: string
{
    use ComparesSelf;
    case ThumbsUp = '👍';
    case Heart = '❤️';
    case Laugh = '😂';
    case Party = '🎉';
    case Eyes = '👀';
    case Done = '✅';

    /**
     * Whether nothing is left to say after it; eyes only mean that somebody looks into it.
     */
    public function closesTalk(): bool
    {
        return $this !== self::Eyes;
    }
}
