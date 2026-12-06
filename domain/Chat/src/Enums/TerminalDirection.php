<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

enum TerminalDirection: string
{
    case Earlier = 'earlier';
    case Later = 'later';
}
