<?php

declare(strict_types=1);

namespace Domain\Books\Enums;

/**
 * What an agent reads of a page.
 */
enum BookPageScope: string
{
    case Whole = 'whole';

    case Revisions = 'revisions';
}
