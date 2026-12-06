<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

enum TerminalDirection: string
{
    case Earlier = 'earlier';
    case Later = 'later';
}
