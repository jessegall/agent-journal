<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * @deprecated
 */
enum TerminalDirection: string
{
    case Older = 'older';
    case Later = 'later';
}
