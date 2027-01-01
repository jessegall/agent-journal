<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * What the declarations of the tree say of a value: always there, maybe null, or nothing that is sure.
 */
enum ValuePresence
{
    case Present;
    case Missing;
    case Unsure;
}
