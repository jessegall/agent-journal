<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * How a tool's output bytes are encoded.
 *
 * @deprecated
 */
enum OutputEncoding: string
{
    case Utf8 = 'utf8';
    case Binary = 'binary';
}
