<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

/**
 * Why the rules of a design system are not taken.
 */
enum RulesFault: string
{
    case NotUtf8 = 'not_utf8';
    case TooLarge = 'too_large';
    case TooManyLines = 'too_many_lines';
    case Hidden = 'hidden';
}
