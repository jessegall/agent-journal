<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

/**
 * @deprecated
 */
enum SessionEndReason: string
{
    case Exit = 'exit';
    case Clear = 'clear';
    case Logout = 'logout';
    case Other = 'other';
}
