<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

/**
 * The reactions an actor can give a message, each an emoji.
 */
enum Reaction: string
{
    case ThumbsUp = '👍';
    case Heart = '❤️';
    case Laugh = '😂';
    case Party = '🎉';
    case Eyes = '👀';
    case Done = '✅';
}
