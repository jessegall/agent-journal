<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * Every kind of element a dock card is built from; the containers hold children, the leaves hold none.
 *
 * @deprecated
 */
enum ElementType: string
{
    case Stack = 'stack';
    case Inline = 'row';
    case Group = 'group';
    case Disclosure = 'disclosure';
    case Subtitle = 'subtitle';
    case StateLabel = 'state-label';
    case CountedProgress = 'counted-progress';
    case IndeterminateProgress = 'indeterminate-progress';
    case Duration = 'duration';
    case ConsoleOutput = 'console-output';
    case MessagesExcerpt = 'messages-excerpt';
    case Button = 'button';
    case RichText = 'rich-text';

    public function isContainer(): bool
    {
        return match ($this) {
            self::Stack, self::Inline, self::Group, self::Disclosure => true,
            default => false,
        };
    }
}
