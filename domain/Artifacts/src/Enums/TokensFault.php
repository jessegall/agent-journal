<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

/**
 * Why the values of a design system are not taken.
 */
enum TokensFault: string
{
    case TooLarge = 'too_large';
    case TooManyGroups = 'too_many_groups';
    case TooManyThemes = 'too_many_themes';
}
